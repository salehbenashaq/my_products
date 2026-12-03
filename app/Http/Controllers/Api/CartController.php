<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): CartResource
    {
        $cart = Cart::forUser($request->user());

        $cart->pruneMissing();

        return new CartResource($cart);
    }

    public function store(StoreCartItemRequest $request): CartResource|JsonResponse
    {
        $cart = Cart::forUser($request->user());

        /** @var Product $product */
        $product = Product::query()->findOrFail($request->integer('product_id'));

        $requested = ($cart->contents()[$product->id] ?? 0) + $request->integer('quantity', 1);

        if ($requested > (int) $product->stock) {
            return response()->json([
                'message' => $this->insufficientStockMessage($product),
                'available' => (int) $product->stock,
            ], 422);
        }

        $cart->add($product->id, $request->integer('quantity', 1));

        return (new CartResource($cart))->response()->setStatusCode(201);
    }

    public function update(UpdateCartItemRequest $request, Product $product): CartResource|JsonResponse
    {
        $cart = Cart::forUser($request->user());
        $quantity = $request->integer('quantity');

        if ($quantity > (int) $product->stock) {
            return response()->json([
                'message' => $this->insufficientStockMessage($product),
                'available' => (int) $product->stock,
            ], 422);
        }

        $cart->update($product->id, $quantity);

        return new CartResource($cart);
    }

    public function destroy(Request $request, Product $product): CartResource
    {
        $cart = Cart::forUser($request->user());

        $cart->remove($product->id);

        return new CartResource($cart);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = Cart::forUser($request->user());
        $cart->clear();

        return response()->json([
            'message' => 'تم إفراغ السلة.',
            'data' => new CartResource($cart),
        ]);
    }

    private function insufficientStockMessage(Product $product): string
    {
        $stock = (int) $product->stock;

        return $stock > 0
            ? 'المتاح من «'.$product->name.'» هو '.$stock.' فقط.'
            : 'نفدت كمية «'.$product->name.'» حاليًا.';
    }
}
