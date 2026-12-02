<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart)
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

        return view('checkout.index', [
            'lines' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
            'shipping' => $this->cart->shipping(),
            'total' => $this->cart->total(),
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
        ], [
            'customer_name.required' => 'الاسم مطلوب.',
            'phone.required' => 'رقم الجوال مطلوب.',
            'city.required' => 'المدينة مطلوبة.',
            'address.required' => 'العنوان مطلوب.',
        ]);

        $quantities = $this->cart->contents();

        if ($quantities === []) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'سلتك فارغة، أضف قطعة قبل تأكيد الطلب.');
        }

        try {
            $order = DB::transaction(function () use ($data, $quantities) {
                $products = Product::query()
                    ->whereIn('id', array_keys($quantities))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $shortages = [];
                $subtotal = 0.0;

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    if (! $product) {
                        $shortages[] = '«قطعة رقم '.$productId.'»: حُذفت من المتجر وأُزيلت من سلتك';

                        continue;
                    }

                    $available = (int) $product->stock;

                    if ($quantity > $available) {
                        $shortages[] = '«'.$product->name.'»: المتاح '.$available.' فقط وطلبت '.$quantity;
                    }

                    $subtotal += round((float) $product->price * $quantity, 2);
                }

                if ($shortages !== []) {
                    throw new InsufficientStockException($shortages);
                }

                $subtotal = round($subtotal, 2);
                $shipping = Cart::shippingFor($subtotal);

                $order = Order::create([
                    ...$data,
                    'user_id' => auth()->id(),
                    'subtotal' => $subtotal,
                    'shipping' => $shipping,
                    'total' => round($subtotal + $shipping, 2),
                    'status' => 'pending',
                ]);

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $quantity,
                        'line_total' => round((float) $product->price * $quantity, 2),
                    ]);

                    $product->decrement('stock', $quantity);
                }

                return $order;
            });
        } catch (InsufficientStockException $e) {
            // إزالة القطع المحذوفة من المتجر حتى لا تمنع المحاولة التالية.
            $this->cart->pruneMissing();

            return redirect()
                ->route('cart.index')
                ->with('error', $e->getMessage().' راجع السلة وعدّل الكميات ثم أعد المحاولة.');
        }

        $this->cart->clear();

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
