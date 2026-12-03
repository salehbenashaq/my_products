<?php

namespace App\Http\Resources;

use App\Services\ApiCart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function __construct(ApiCart $cart)
    {
        parent::__construct($cart);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ApiCart $cart */
        $cart = $this->resource;

        return [
            'items' => array_map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'name' => $line['product']->name,
                'unit_price' => (float) $line['product']->price,
                'quantity' => $line['quantity'],
                'line_total' => $line['line_total'],
                'stock' => (int) $line['product']->stock,
                'image_url' => $line['product']->imageUrl(),
            ], $cart->items()),
            'count' => $cart->count(),
            'subtotal' => $cart->subtotal(),
            'shipping' => $cart->shipping(),
            'total' => $cart->total(),
            'free_shipping_threshold' => \App\Services\Cart::FREE_SHIPPING_THRESHOLD,
            'currency' => 'SAR',
        ];
    }
}
