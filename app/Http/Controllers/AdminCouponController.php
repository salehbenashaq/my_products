<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest('id')->paginate(15),
            'types' => Coupon::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.required' => 'كود الخصم مطلوب.',
            'code.unique' => 'هذا الكود موجود مسبقًا.',
            'value.required' => 'قيمة الخصم مطلوبة.',
        ]);

        $data['code'] = mb_strtoupper(trim($data['code']));
        $data['min_subtotal'] = $data['min_subtotal'] ?? 0;
        $data['active'] = true;

        if ($data['type'] === 'percent' && (float) $data['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'نسبة الخصم لا تتجاوز 100%.']);
        }

        $coupon = Coupon::create($data);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'تم إنشاء الكوبون «'.$coupon->code.'».');
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['active' => ! $coupon->active]);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', $coupon->active
                ? 'تم تفعيل الكوبون «'.$coupon->code.'».'
                : 'تم تعطيل الكوبون «'.$coupon->code.'».');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'تم حذف الكوبون.');
    }
}
