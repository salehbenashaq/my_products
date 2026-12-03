<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(): View
    {
        $reviews = Review::query()
            ->with(['product', 'user'])
            ->orderBy('approved')
            ->latest('id')
            ->paginate(15);

        return view('admin.reviews.index', ['reviews' => $reviews]);
    }

    public function approve(Review $review): RedirectResponse
    {
        $review->update(['approved' => ! $review->approved]);

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', $review->approved
                ? 'تم نشر التقييم على صفحة المنتج.'
                : 'تم إخفاء التقييم من صفحة المنتج.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', 'تم حذف التقييم.');
    }
}
