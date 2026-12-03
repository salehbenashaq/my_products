<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CheckoutInProgressException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidCouponException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Cart;
use App\Services\OrderPlacer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(private OrderPlacer $orders)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->withCount('items')
            ->latest('id')
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        abort_unless($order->user_id === $request->user()->id, 403, 'لا تملك صلاحية عرض هذا الطلب.');

        $order->load('items');

        return new OrderResource($order);
    }

    /**
     * تحويل سلة الـ API إلى طلب.
     *
     * الحماية من التكرار:
     *  - ترويسة Idempotency-Key: إعادة إرسال الطلب نفسه تُرجع الطلب الأصلي (200) بدل طلب جديد.
     *  - بدون ترويسة: الكميات تُقرأ داخل قفل المستخدم ثم تُفرَّغ السلة داخل نفس المعاملة،
     *    فأي محاولة لاحقة تجد سلة فارغة ولا تنشئ طلبًا ثانيًا ولا تخصم المخزون مرتين.
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $cart = Cart::forUser($request->user());
        $data = $request->validated();

        try {
            $placed = $this->orders->place(
                $request->user()->id,
                fn (): array => $cart->contents(),
                $data,
                $this->idempotencyKey($request),
                fn () => $cart->clear(),
            );
        } catch (InsufficientStockException $e) {
            $cart->pruneMissing();

            return response()->json([
                'message' => $e->getMessage().' راجع السلة وعدّل الكميات ثم أعد المحاولة.',
                'errors' => ['cart' => $e->details],
            ], 422);
        } catch (CheckoutInProgressException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409)->header('Retry-After', '1');
        } catch (InvalidCouponException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['coupon_code' => [$e->getMessage()]],
            ], 422);
        }

        $placed->order->load('items');

        return (new OrderResource($placed->order))
            ->response()
            ->setStatusCode($placed->replayed ? 200 : 201);
    }

    private function idempotencyKey(Request $request): ?string
    {
        $raw = trim((string) $request->header('Idempotency-Key', ''));

        if ($raw === '') {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9._:-]/', '', $raw) ?? '';

        return $clean === '' ? null : Str::limit($clean, 80, '');
    }
}
