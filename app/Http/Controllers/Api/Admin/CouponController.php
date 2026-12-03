<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Coupon::query()->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['code'] = mb_strtoupper($data['code']);

        $coupon = Coupon::create($data);

        return response()->json(['data' => $coupon], 201);
    }

    public function update(Request $request, Coupon $coupon): JsonResponse
    {
        $data = $this->validated($request, $coupon->id);

        $coupon->update($data);

        return response()->json(['data' => $coupon->fresh()]);
    }

    public function toggle(Coupon $coupon): JsonResponse
    {
        $coupon->update(['active' => ! $coupon->active]);

        return response()->json([
            'message' => $coupon->active ? 'تم تفعيل الكوبون.' : 'تم تعطيل الكوبون.',
            'data' => $coupon->fresh(),
        ]);
    }

    public function destroy(Coupon $coupon): JsonResponse
    {
        $coupon->delete();

        return response()->json(['message' => 'تم حذف الكوبون.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'.($ignoreId ? ','.$ignoreId : '')],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'expires_at' => ['nullable', 'date'],
            'active' => ['sometimes', 'boolean'],
        ]);

        if ($data['type'] === 'percent' && (float) $data['value'] > 100) {
            abort(response()->json([
                'message' => 'نسبة الخصم لا تتجاوز 100%.',
                'errors' => ['value' => ['نسبة الخصم لا تتجاوز 100%.']],
            ], 422));
        }

        return $data;
    }
}
