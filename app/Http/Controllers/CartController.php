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
                __('ui.messages.cart_pruned', ['count' => count($removed)])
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

        return back()->with('success', __('ui.messages.added_to_cart', ['name' => $product->displayName()]));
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
            ->with('success', __('ui.messages.cart_updated', ['name' => $product->displayName()]));
    }

    public function remove(Product $product): RedirectResponse
    {
        $this->cart->remove($product->id);

        return redirect()
            ->route('cart.index')
            ->with('success', __('ui.messages.cart_removed', ['name' => $product->displayName()]));
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()
            ->route('cart.index')
            ->with('success', __('ui.messages.cart_cleared'));
    }

    private function insufficientStockMessage(Product $product): string
    {
        $stock = (int) $product->stock;

        return $stock > 0
            ? __('ui.messages.available_only', ['name' => $product->displayName(), 'stock' => $stock])
            : __('ui.messages.sold_out', ['name' => $product->displayName()]);
    }
}
