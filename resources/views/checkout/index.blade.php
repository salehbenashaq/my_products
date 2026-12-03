@extends('layouts.app')

@section('title', 'إتمام الطلب — معرض صالح وبابقي')

@section('content')
    <section class="checkout-page">
        <div class="container">
            <header class="cart-head">
                <span class="eyebrow">الخطوة الأخيرة</span>
                <h1 class="page-title">إتمام الطلب</h1>
                <p>أدخل بيانات التوصيل وسنتولى نحن الباقي. الدفع عند الاستلام.</p>
            </header>

            <div class="checkout-layout">
                <section class="panel">
                    <div class="panel__head">
                        <h2 class="panel__title">بيانات التوصيل</h2>
                        <span class="panel__hint">جميع الحقول مطلوبة إلا الملاحظات</span>
                    </div>
                    <div class="panel__body">
                        <form action="{{ route('checkout.store') }}" method="POST" class="form-grid">
                            @csrf
                            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

                            <div class="field">
                                <label for="customer_name">الاسم الكامل</label>
                                <input id="customer_name" type="text" name="customer_name"
                                       class="input @error('customer_name') is-invalid @enderror"
                                       value="{{ old('customer_name', auth()->user()->name) }}" required maxlength="120">
                                @error('customer_name')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field">
                                <label for="phone">رقم الجوال</label>
                                <input id="phone" type="tel" name="phone"
                                       class="input @error('phone') is-invalid @enderror"
                                       value="{{ old('phone') }}" required maxlength="32"
                                       placeholder="05xxxxxxxx" dir="ltr">
                                @error('phone')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field">
                                <label for="city">المدينة</label>
                                <input id="city" type="text" name="city"
                                       class="input @error('city') is-invalid @enderror"
                                       value="{{ old('city') }}" required maxlength="120" placeholder="مثال: الرياض">
                                @error('city')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <label for="address">العنوان التفصيلي</label>
                                <input id="address" type="text" name="address"
                                       class="input @error('address') is-invalid @enderror"
                                       value="{{ old('address') }}" required maxlength="500"
                                       placeholder="الحي، الشارع، رقم المبنى">
                                @error('address')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <label for="notes">ملاحظات (اختياري)</label>
                                <textarea id="notes" name="notes" class="textarea" rows="3" maxlength="1000"
                                          placeholder="أي تفاصيل تساعدنا في التوصيل">{{ old('notes') }}</textarea>
                                @error('notes')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--gold">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> تأكيد الطلب
                                    </button>
                                    <a href="{{ route('cart.index') }}" class="btn btn--quiet">رجوع إلى السلة</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>

                <aside class="cart-summary">
                    <h2>ملخص الطلب</h2>

                    <div class="checkout-summary__items">
                        @foreach($lines as $line)
                            <div class="checkout-summary__item">
                                <span><strong>{{ $line['product']->name }}</strong> × {{ $line['quantity'] }}</span>
                                <span>{{ \App\Support\Money::format($line['line_total']) }} ريال</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="cart-summary__rows">
                        <div class="cart-summary__row">
                            <span>المجموع الفرعي</span>
                            <span>{{ \App\Support\Money::format($subtotal) }} ريال</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>التوصيل</span>
                            <span>{{ $shipping > 0 ? \App\Support\Money::format($shipping).' ريال' : 'مجاني' }}</span>
                        </div>
                    </div>

                    <div class="cart-summary__total">
                        <span>الإجمالي</span>
                        <strong>{{ \App\Support\Money::format($total) }} <small>ريال</small></strong>
                    </div>

                    <p class="checkout-note">
                        <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                        الدفع نقدًا عند الاستلام.
                    </p>
                </aside>
            </div>
        </div>
    </section>
@endsection
