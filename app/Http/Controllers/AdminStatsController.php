<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class AdminStatsController extends Controller
{
    /**
     * صفحة إحصاءات الإدارة: المبيعات، الطلبات، المخزون المنخفض، الأكثر مبيعًا.
     */
    public function index(): View
    {
        $notCancelled = fn ($query) => $query->where('status', '!=', 'cancelled');

        return view('admin.stats.index', [
            'revenue' => round((float) Order::query()->where('status', '!=', 'cancelled')->sum('total'), 2),
            'monthRevenue' => round((float) Order::query()
                ->where('status', '!=', 'cancelled')
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('total'), 2),
            'ordersCount' => Order::count(),
            'byStatus' => Order::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'productsCount' => Product::count(),
            'usersCount' => User::count(),
            'newUsers' => User::where('created_at', '>=', now()->subDays(30))->count(),
            'lowStock' => Product::query()
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->limit(8)
                ->get(),
            'topProducts' => OrderItem::query()
                ->select('product_name')
                ->selectRaw('SUM(quantity) as sold')
                ->selectRaw('SUM(line_total) as amount')
                ->whereHas('order', $notCancelled)
                ->groupBy('product_name')
                ->orderByDesc('sold')
                ->limit(5)
                ->get(),
            'pendingReviews' => Review::where('approved', false)->count(),
            'recentOrders' => Order::query()->latest('id')->limit(5)->get(),
        ]);
    }
}
