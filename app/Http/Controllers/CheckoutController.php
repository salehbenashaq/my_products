<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutInProgressException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidCouponException;
use App\Models\Order;
use App\Services\Cart;
use App\Services\OrderPlacer;
use App\Services\OrderStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private Cart $cart,
        private OrderPlacer $orders,
        private OrderStatusUpdater $statuses,
    ) {
    }

    public function create(): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('info', __('ui.messages.cart_empty'));
        }

        if ($this->cart->shortages() !== []) {
            return redirect()->route('cart.index');
        }

        // رمز لمرة واحدة: يُستهلك عند أول إرسال، فيمنع النقر المزدوج من إنشاء طلبين.
        $checkoutToken = Str::random(40);
        session()->put('checkout.token', $checkoutToken);

        return view('checkout.index', [
            'lines' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
            'shipping' => $this->cart->shipping(),
            'total' => $this->cart->total(),
            'checkoutToken' => $checkoutToken,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32'],
            'city' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'checkout_token' => ['required', 'string', 'min:16', 'max:64'],
        ], [
            'customer_name.required' => __('ui.validation.customer_name'),
            'phone.required' => __('ui.validation.phone'),
            'city.required' => __('ui.validation.city'),
            'address.required' => __('ui.validation.address'),
        ]);

        $token = (string) $data['checkout_token'];
        unset($data['checkout_token']);

        // استهلاك الرمز مرة واحدة أولًا: إعادة إرسال النموذج نفسه لا تُنشئ طلبًا ثانيًا.
        if (! Cache::add('checkout:token:'.$token, 1, 3600)) {
            return redirect()
                ->route('orders.index')
                ->with('info', __('ui.messages.order_duplicate'));
        }

        if ($this->cart->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', __('ui.messages.cart_empty_confirm'));
        }

        try {
            $placed = $this->orders->place(
                (int) auth()->id(),
                fn (): array => $this->cart->contents(),
                $data,
            );
        } catch (InsufficientStockException $e) {
            Cache::forget('checkout:token:'.$token);

            // إزالة القطع المحذوفة من المتجر حتى لا تمنع المحاولة التالية.
            $this->cart->pruneMissing();

            return redirect()
                ->route('cart.index')
                ->with('error', __('ui.messages.stock_retry', ['message' => $e->getMessage()]));
        } catch (CheckoutInProgressException $e) {
            Cache::forget('checkout:token:'.$token);

            return redirect()
                ->route('cart.index')
                ->with('info', $e->getMessage());
        } catch (InvalidCouponException $e) {
            // الرمز يعود صالحًا: العميل يحتاج إدخال كود آخر بدل أن يفقد سلته.
            Cache::forget('checkout:token:'.$token);

            return redirect()
                ->route('checkout.create')
                ->withErrors(['coupon_code' => $e->getMessage()])
                ->withInput();
        }

        $this->cart->clear();
        session()->forget('checkout.token');

        $order = $placed->order;

        return redirect()
            ->route('orders.show', $order)
            ->with('success', __('ui.messages.order_received', ['id' => $order->id]));
    }

    /**
     * إلغاء العميل لطلبه بنفسه داخل المدة المسموحة، مع إعادة المخزون.
     */
    public function cancel(Order $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        if (! $order->canBeCancelledBy(auth()->user())) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', __('ui.messages.cancel_not_allowed'));
        }

        $this->statuses->update($order, 'cancelled');

        return redirect()
            ->route('orders.show', $order)
            ->with('success', __('ui.messages.order_cancelled'));
    }

    public function index(): View
    {
        $orders = Order::query()
            ->where('user_id', auth()->id())
            ->with('items')
            ->latest('id')
            ->paginate(10);

        return view('orders.index', ['orders' => $orders]);
    }

    public function show(Order $order): View
    {
        $user = auth()->user();

        abort_unless($order->user_id === $user->id || $user->isAdmin(), 403);

        $order->load('items');

        return view('orders.show', ['order' => $order]);
    }
}
