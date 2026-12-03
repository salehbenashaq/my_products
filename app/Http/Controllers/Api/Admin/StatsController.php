<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'revenue' => round((float) Order::where('status', '!=', 'cancelled')->sum('total'), 2),
                'month_revenue' => round((float) Order::where('status', '!=', 'cancelled')
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->sum('total'), 2),
                'orders' => [
                    'total' => Order::count(),
                    'by_status' => Order::query()
                        ->selectRaw('status, COUNT(*) as total')
                        ->groupBy('status')
                        ->pluck('total', 'status'),
                ],
                'products' => Product::count(),
                'users' => User::count(),
                'pending_reviews' => Review::where('approved', false)->count(),
            ],
        ]);
    }
}
