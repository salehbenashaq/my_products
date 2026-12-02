<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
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

        $status = $validated['status'];
        $previous = $order->status;

        if ($previous === $status) {
            return redirect()
                ->route('admin.orders.index')
                ->with('info', 'الطلب #'.$order->id.' بالحالة نفسها بالفعل.');
        }

        if ($previous === 'cancelled') {
            return redirect()
                ->route('admin.orders.index')
                ->with('error', 'الطلب #'.$order->id.' ملغي، ولا يمكن تغيير حالته حتى لا تختلّ الكميات.');
        }

        DB::transaction(function () use ($order, $status, $previous) {
            if ($status === 'cancelled') {
                $order->load('items');

                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::query()
                            ->whereKey($item->product_id)
                            ->increment('stock', $item->quantity);
                    }
                }
            }

            $order->update(['status' => $status]);
        });

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'تم تحديث حالة الطلب #'.$order->id.' إلى «'.$order->statusLabel().'».'); 
    }
}
