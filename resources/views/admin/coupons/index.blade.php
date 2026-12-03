@extends('layouts.admin')

@section('title', 'كوبونات الخصم — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'الكوبونات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">التسويق</span>
            <h1 class="page-title">كوبونات الخصم</h1>
            <p class="page-sub">أنشئ أكواد خصم بنسبة أو بمبلغ ثابت، وحدّد حدًا أدنى وحصة استخدام.</p>
        </div>
    </div>

    <div class="admin-grid">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">إنشاء كوبون</h2>
            </div>
            <div class="panel__body">
                <form action="{{ route('admin.coupons.store') }}" method="POST" class="form-grid">
                    @csrf

                    <div class="field">
                        <label for="code">الكود</label>
                        <input id="code" type="text" name="code" class="input @error('code') is-invalid @enderror"
                               value="{{ old('code') }}" required maxlength="40" placeholder="WELCOME10" dir="ltr">
                        @error('code')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="type">النوع</label>
                        <select id="type" name="type" class="select" required>
                            @foreach($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="value">القيمة</label>
                        <input id="value" type="number" name="value" class="input @error('value') is-invalid @enderror"
                               value="{{ old('value') }}" required step="0.01" min="0.01" dir="ltr">
                        @error('value')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="min_subtotal">الحد الأدنى للطلب (ريال)</label>
                        <input id="min_subtotal" type="number" name="min_subtotal" class="input"
                               value="{{ old('min_subtotal', 0) }}" step="0.01" min="0" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="max_discount">سقف الخصم (اختياري)</label>
                        <input id="max_discount" type="number" name="max_discount" class="input"
                               value="{{ old('max_discount') }}" step="0.01" min="0.01" placeholder="بلا سقف" dir="ltr">
                        <span class="field__hint">يُستخدم مع الخصم النسبي لتحديد أقصى مبلغ.</span>
                    </div>

                    <div class="field">
                        <label for="per_user_limit">حد الاستخدام لكل مستخدم (اختياري)</label>
                        <input id="per_user_limit" type="number" name="per_user_limit" class="input"
                               value="{{ old('per_user_limit') }}" step="1" min="1" placeholder="بلا حد" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="usage_limit">حد الاستخدام (اختياري)</label>
                        <input id="usage_limit" type="number" name="usage_limit" class="input"
                               value="{{ old('usage_limit') }}" step="1" min="1" placeholder="بلا حد" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="expires_at">تاريخ الانتهاء (اختياري)</label>
                        <input id="expires_at" type="date" name="expires_at" class="input" value="{{ old('expires_at') }}">
                    </div>

                    <div class="field field--full">
                        <div class="form-actions">
                            <button type="submit" class="btn btn--gold">
                                <i class="fas fa-check" aria-hidden="true"></i> إنشاء الكوبون
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">الكوبونات</h2>
                <span class="panel__hint">{{ $coupons->total() }} كوبون</span>
            </div>
            <div class="panel__body">
                @if($coupons->isEmpty())
                    <p class="field__hint">لا توجد كوبونات بعد.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>الكود</th><th>الخصم</th><th>الحد الأدنى</th><th>الاستخدام</th><th>الحالة</th><th>إجراء</th></tr>
                            </thead>
                            <tbody>
                                @foreach($coupons as $coupon)
                                    <tr>
                                        <td class="cell-main" dir="ltr">{{ $coupon->code }}</td>
                                        <td>
                                            {{ $coupon->type === 'percent'
                                                ? \App\Support\Money::format($coupon->value).'%'
                                                : \App\Support\Money::format($coupon->value).' ريال' }}
                                        </td>
                                        <td>{{ \App\Support\Money::format($coupon->min_subtotal) }} ريال</td>
                                        <td>
                                            {{ $coupon->used_count }} /
                                            {{ $coupon->usage_limit ?? '∞' }}
                                        </td>
                                        <td>
                                            <span class="badge {{ $coupon->active ? 'badge--gold' : 'badge--dark' }}">
                                                {{ $coupon->active ? 'مفعّل' : 'معطّل' }}
                                            </span>
                                        </td>
                                        <td class="cell-actions-cell">
                                            <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST" class="cell-inline">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn btn--outline btn--sm">
                                                    {{ $coupon->active ? 'تعطيل' : 'تفعيل' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="cell-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--quiet btn--sm">حذف</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="panel__foot">
                        {{ $coupons->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
