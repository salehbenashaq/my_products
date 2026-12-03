<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_en' => $this->name_en,
            'display_name' => $this->displayName(),
            'description' => $this->description,
            'description_en' => $this->description_en,
            'price' => (float) $this->price,
            'stock' => (int) $this->stock,
            'in_stock' => (int) $this->stock > 0,
            'image_url' => $this->imageUrl(),
            'images' => $this->whenLoaded('images', fn () => $this->images
                ->map(fn ($image) => $image->url())
                ->filter()
                ->values()
                ->all()),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
