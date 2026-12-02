@extends('layouts.app')

@section('title', 'الطلب #' . $order->id . ' — معرض صالح وبابقي')

@section('content')
    <section class="order-page">
        <div class="container">
            <article class="order-card">
                <span class="order-success__icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>

                <h1>الطلب <span dir="ltr">#{{ $order->id }}</span></h1>
                <p>سنتواصل معك على {{ $order->phone }} لتأكيد التوصيل.</p>

                <dl class="order-meta">
                    <div>
                        <dt>حالة الطلب</dt>
                        <dd><span class="badge badge--gold">{{ $order->statusLabel() }}</span></dd>
                    </div>
                    <div>
                        <dt>المدينة</dt>
                        <dd>{{ $order->city }}</dd>
                    </div>
                    <div>
                        <dt>تاريخ الطلب</dt>
                        <dd>{{ $order->created_at?->locale('ar')->translatedFormat('j F Y') }}</dd>
                    </div>
                </dl>

                <div class="order-items">
                    @foreach($order->items as $item)
                        <div class="order-item">
                            <span>
                                {{ $item->product_name }}
                                <small>× {{ $item->quantity }} · {{ \App\Support\Money::format($item->unit_price) }} ريال</small>
                            </span>
                            <span>{{ \App\Support\Money::format($item->line_total) }} ريال</span>
                        </div>
                    @endforeach
                </div>

                <div class="cart-summary__rows order-rows">
                    <div class="cart-summary__row">
                        <span>المجموع الفرعي</span>
                        <span>{{ \App\Support\Money::format($order->subtotal) }} ريال</span>
                    </div>
                    <div class="cart-summary__row">
                        <span>التوصيل</span>
                        <span>{{ (float) $order->shipping > 0 ? \App\Support\Money::format($order->shipping).' ريال' : 'مجاني' }}</span>
                    </div>
                </div>

                <div class="cart-summary__total">
                    <span>الإجمالي</span>
                    <strong>{{ \App\Support\Money::format($order->total) }} <small>ريال</small></strong>
                </div>

                <div class="order-address">
                    <span class="eyebrow">عنوان التوصيل</span>
                    <p>{{ $order->address }} — {{ $order->city }}</p>
                    @if($order->notes)
                        <p class="order-address__note">ملاحظات: {{ $order->notes }}</p>
                    @endif
                </div>

                <div class="btn-row order-actions">
                    <a href="{{ route('products.index') }}" class="btn btn--gold">متابعة التصفح</a>
                    <a href="{{ route('cart.index') }}" class="btn btn--outline">عرض السلة</a>
                </div>
            </article>
        </div>
    </section>
@endsection
