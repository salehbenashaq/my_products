<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = Wishlist::query()
            ->with(['product.category'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->filter(fn (Wishlist $item) => $item->product !== null)
            ->values();

        return view('wishlist.index', ['items' => $items]);
    }

    /**
     * إضافة/إزالة بضغطة واحدة.
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $existing = Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('info', __('ui.messages.wishlist_removed', ['name' => $product->displayName()]));
        }

        Wishlist::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', __('ui.messages.wishlist_added', ['name' => $product->displayName()]));
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('info', __('ui.messages.wishlist_removed', ['name' => $product->displayName()]));
    }
}
