<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderStatusUpdater;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(private OrderStatusUpdater $statuses)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when(is_string($request->query('status')) && $request->query('status') !== '', function ($query) use ($request) {
                $query->where('status', $request->query('status'));
            })
            ->latest('id')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        $order->load(['items', 'user']);

        return new OrderResource($order);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(Order::STATUSES))],
        ]);

        try {
            $changed = $this->statuses->update($order, $data['status']);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $order->refresh()->load('items');

        return response()->json([
            'message' => $changed ? 'تم تحديث حالة الطلب.' : 'الطلب بالحالة نفسها بالفعل.',
            'data' => new OrderResource($order),
        ]);
    }
}
