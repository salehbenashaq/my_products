<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderStatusUpdater;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function __construct(private OrderStatusUpdater $statuses)
    {
    }

    public function index(): View
    {
        $orders = Order::query()
            ->withCount('items')
            ->latest('id')
            ->paginate(15);

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(Order::STATUSES))],
        ]);

        try {
            $changed = $this->statuses->update($order, $validated['status']);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error', $e->getMessage());
        }

        if (! $changed) {
            return redirect()
                ->route('admin.orders.index')
                ->with('info', 'الطلب #'.$order->id.' بالحالة نفسها بالفعل.');
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'تم تحديث حالة الطلب #'.$order->id.' إلى «'.$order->fresh()->statusLabel().'».');
    }
}
