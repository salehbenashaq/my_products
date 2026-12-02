@extends('layouts.app')

@section('title', 'طلباتي — معرض صالح وبابقي')

@section('content')
    <section class="cart-page orders-page">
        <div class="container">
            <div class="orders-shell">
                <header class="cart-head">
                    <span class="eyebrow">حسابي</span>
                    <h1 class="page-title">طلباتي</h1>
                    <p>تابع حالة كل طلب سابق، واطّلع على تفاصيله وقطعه.</p>
                </header>

                @if($orders->isEmpty())
                    <div class="empty">
                        <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                        <h2>لا توجد طلبات بعد</h2>
                        <p>لم تُكمل أي طلب حتى الآن. ابدأ من المجموعة واختر ما يناسبك.</p>
                        <div class="btn-row btn-row--center">
                            <a href="{{ route('products.index') }}" class="btn btn--gold">تصفّح المجموعة</a>
                        </div>
                    </div>
                @else
                    <div class="orders-list">
                        @foreach($orders as $order)
                            @php
                                $tone = match ($order->status) {
                                    'pending', 'confirmed' => 'badge--gold',
                                    'shipped', 'completed' => 'badge--dark',
                                    default => '',
                                };
                            @endphp

                            <article class="order-row">
                                <header class="order-row__head">
                                    <span class="order-row__num" dir="ltr">#{{ $order->id }}</span>

                                    <span class="badge {{ $tone }}">{{ $order->statusLabel() }}</span>

                                    <time class="order-row__date" datetime="{{ $order->created_at?->toDateString() }}">
                                        {{ $order->created_at?->locale('ar')->translatedFormat('j F Y') }}
                                    </time>
                                </header>

                                <div class="order-row__chips">
                                    @foreach($order->items->take(4) as $item)
                                        <span class="order-chip">
                                            {{ $item->product_name }}
                                            <b>×{{ $item->quantity }}</b>
                                        </span>
                                    @endforeach

                                    @if($order->items->count() > 4)
                                        <span class="order-chip order-chip--more">+{{ $order->items->count() - 4 }} قطع أخرى</span>
                                    @endif
                                </div>

                                <footer class="order-row__foot">
                                    <span class="order-row__count">
                                        {{ $order->items->sum('quantity') }} قطعة
                                    </span>

                                    <span class="order-row__total">
                                        الإجمالي
                                        <strong>{{ \App\Support\Money::format($order->total) }} <small>ريال</small></strong>
                                    </span>

                                    <a href="{{ route('orders.show', $order) }}" class="btn btn--outline btn--sm">
                                        تفاصيل الطلب
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                    </a>
                                </footer>
                            </article>
                        @endforeach
                    </div>

                    @if($orders->hasPages())
                        <div class="orders-foot">
                            {{ $orders->links('partials.pagination') }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </section>
@endsection
