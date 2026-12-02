<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private Cart $cart)
    {
    }

    public function index(): View
    {
        $removed = $this->cart->pruneMissing();

        if ($removed !== []) {
            session()->now(
                'info',
                'حُذفت من سلتك '.count($removed).' قطعة لم تعد متوفرة في المتجر.'
            );
        }

        return view('cart.index', [
            'lines' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
            'shipping' => $this->cart->shipping(),
            'total' => $this->cart->total(),
            'shortages' => $this->cart->shortages(),
        ]);
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $requested = ($this->cart->contents()[$product->id] ?? 0)
            + (int) ($validated['quantity'] ?? 1);

        if ($requested > (int) $product->stock) {
            return back()->with('error', $this->insufficientStockMessage($product));
        }

        $this->cart->add($product->id, (int) ($validated['quantity'] ?? 1));

        return back()->with('success', 'تمت إضافة «'.$product->name.'» إلى السلة.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $quantity = (int) $validated['quantity'];

        if ($quantity > (int) $product->stock) {
            return redirect()
                ->route('cart.index')
                ->with('error', $this->insufficientStockMessage($product));
        }

        $this->cart->update($product->id, $quantity);

        return redirect()
            ->route('cart.index')
            ->with('success', 'تم تحديث كمية «'.$product->name.'».'); 
    }

    public function remove(Product $product): RedirectResponse
    {
        $this->cart->remove($product->id);

        return redirect()
            ->route('cart.index')
            ->with('success', 'تمت إزالة «'.$product->name.'» من السلة.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()
            ->route('cart.index')
            ->with('success', 'تم إفراغ السلة.');
    }

    private function insufficientStockMessage(Product $product): string
    {
        $stock = (int) $product->stock;

        return $stock > 0
            ? 'المتاح من «'.$product->name.'» هو '.$stock.' فقط.'
            : 'نفدت كمية «'.$product->name.'» حاليًا.';
    }
}
