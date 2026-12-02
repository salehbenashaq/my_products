@extends('layouts.app')

@section('title', 'سلة المشتريات — معرض صالح وبابقي')

@section('content')
    <section class="cart-page">
        <div class="container">
            <header class="cart-head">
                <span class="eyebrow">السلة</span>
                <h1 class="page-title">سلة المشتريات</h1>
                <p>راجع قطعك، عدّل الكميات، ثم أكمل الطلب في خطوة واحدة.</p>
            </header>

            @if(! empty($shortages) && ! session('error'))
                <div class="alerts" role="alert">
                    @foreach($shortages as $shortage)
                        <div class="alert alert--error">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <span>
                                «{{ $shortage['product']->name }}»: طلبت {{ $shortage['requested'] }} والمتاح {{ $shortage['available'] }} فقط. عدّل الكمية للمتابعة.
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(empty($lines))
                <div class="empty">
                    <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></span>
                    <h2>سلتك فارغة</h2>
                    <p>لم تُضف أي قطعة بعد. ابدأ من المجموعة واختر ما يناسبك.</p>
                    <div class="btn-row btn-row--center">
                        <a href="{{ route('products.index') }}" class="btn btn--gold">تصفّح المجموعة</a>
                    </div>
                </div>
            @else
                <div class="cart-layout">
                    <section class="panel cart-list">
                        <div class="panel__head">
                            <h2 class="panel__title">القطع ({{ count($lines) }})</h2>
                            <form action="{{ route('cart.clear') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--quiet btn--sm">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i> إفراغ السلة
                                </button>
                            </form>
                        </div>

                        <div class="panel__body">
                            @foreach($lines as $line)
                                @php($product = $line['product'])
                                <article class="cart-item">
                                    <div class="cart-item__media">
                                        @if($product->imageUrl())
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                                        @else
                                            <span class="cart-item__monogram" aria-hidden="true">ص</span>
                                        @endif
                                    </div>

                                    <div class="cart-item__body">
                                        <span class="cart-item__cat">{{ $product->category?->name ?? 'مختارات المعرض' }}</span>
                                        <h3 class="cart-item__title">{{ $product->name }}</h3>
                                        <span class="cart-item__price">
                                            {{ \App\Support\Money::format($product->price) }} ريال للقطعة
                                        </span>
                                    </div>

                                    <div class="cart-item__controls">
                                        <div class="qty">
                                            <form action="{{ route('cart.update', $product) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ $line['quantity'] - 1 }}">
                                                <button type="submit" aria-label="تقليل كمية {{ $product->name }}">−</button>
                                            </form>
                                            <span class="qty__value">{{ $line['quantity'] }}</span>
                                            <form action="{{ route('cart.update', $product) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ $line['quantity'] + 1 }}">
                                                <button type="submit" aria-label="زيادة كمية {{ $product->name }}">+</button>
                                            </form>
                                        </div>

                                        <span class="cart-item__line">
                                            {{ \App\Support\Money::format($line['line_total']) }} ريال
                                        </span>

                                        <form action="{{ route('cart.remove', $product) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn cart-item__remove"
                                                    title="إزالة {{ $product->name }}"
                                                    aria-label="إزالة {{ $product->name }} من السلة">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>

                    <aside class="cart-summary">
                        <h2>ملخص الطلب</h2>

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

                        @if($shipping > 0)
                            <p class="cart-summary__note">
                                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                أضف {{ \App\Support\Money::format(\App\Services\Cart::FREE_SHIPPING_THRESHOLD - $subtotal) }} ريال للحصول على توصيل مجاني.
                            </p>
                        @else
                            <p class="cart-summary__note">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                مبروك، توصيل هذا الطلب مجاني.
                            </p>
                        @endif

                        <div class="cart-summary__total">
                            <span>الإجمالي</span>
                            <strong>{{ \App\Support\Money::format($total) }} <small>ريال</small></strong>
                        </div>

                        @if(empty($shortages))
                            <a href="{{ route('checkout.create') }}" class="btn btn--gold btn--block">
                                <i class="fa-solid fa-lock" aria-hidden="true"></i> إتمام الطلب
                            </a>
                        @else
                            <button type="button" class="btn btn--gold btn--block" disabled>
                                <i class="fa-solid fa-lock" aria-hidden="true"></i> عدّل الكميات للمتابعة
                            </button>
                        @endif
                        <a href="{{ route('products.index') }}" class="btn btn--quiet btn--block">متابعة التصفح</a>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
