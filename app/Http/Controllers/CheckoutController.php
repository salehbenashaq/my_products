<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutInProgressException;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Services\Cart;
use App\Services\OrderPlacer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart, private OrderPlacer $orders)
    {
    }

    public function create(): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('info', 'سلتك فارغة، أضف قطعة واحدة على الأقل قبل إتمام الطلب.');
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
            'checkout_token' => ['required', 'string', 'min:16', 'max:64'],
        ], [
            'customer_name.required' => 'الاسم مطلوب.',
            'phone.required' => 'رقم الجوال مطلوب.',
            'city.required' => 'المدينة مطلوبة.',
            'address.required' => 'العنوان مطلوب.',
        ]);

        $token = (string) $data['checkout_token'];
        unset($data['checkout_token']);

        if ($this->cart->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'سلتك فارغة، أضف قطعة قبل تأكيد الطلب.');
        }

        // استهلاك الرمز مرة واحدة: إن سبق إرساله فالطلب الأول هو المعتمد.
        if (! Cache::add('checkout:token:'.$token, 1, 3600)) {
            return redirect()
                ->route('orders.index')
                ->with('info', 'تم استلام هذا الطلب مسبقًا، ولم يُنشأ طلب جديد.');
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
                ->with('error', $e->getMessage().' راجع السلة وعدّل الكميات ثم أعد المحاولة.');
        } catch (CheckoutInProgressException $e) {
            Cache::forget('checkout:token:'.$token);

            return redirect()
                ->route('cart.index')
                ->with('info', $e->getMessage());
        }

        $this->cart->clear();
        session()->forget('checkout.token');

        $order = $placed->order;

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'تم استلام طلبك رقم #'.$order->id.' بنجاح.');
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
