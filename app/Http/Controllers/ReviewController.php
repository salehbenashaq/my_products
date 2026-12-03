<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * تقييم واحد لكل مستخدم لكل منتج؛ يُحدَّث السابق ويُعاد للمراجعة.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => __('ui.validation.rating_required'),
            'rating.min' => __('ui.validation.rating_min'),
            'rating.max' => __('ui.validation.rating_max'),
        ]);

        Review::updateOrCreate(
            [
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
            ],
            [
                'rating' => $data['rating'],
                'body' => $data['body'] ?? null,
                'approved' => false,
            ]
        );

        return redirect()
            ->route('products.show', $product)
            ->with('success', __('ui.messages.review_saved'));
    }
}
