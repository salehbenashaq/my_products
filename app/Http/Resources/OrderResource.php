<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->phone,
                'city' => $this->city,
                'address' => $this->address,
                'notes' => $this->notes,
            ],
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'coupon_code' => $this->coupon_code,
            'shipping' => (float) $this->shipping,
            'total' => (float) $this->total,
            'items_count' => $this->whenCounted('items'),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
