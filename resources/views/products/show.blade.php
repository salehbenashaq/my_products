@extends('layouts.app')

@section('title', $product->name . ' — معرض صالح وبابقي')

@section('content')
    @php
        $reference = '#' . str_pad((string) $product->id, 3, '0', STR_PAD_LEFT);
    @endphp

    <section class="product-detail">
        <div class="container">
            <nav class="crumbs" aria-label="مسار التصفح">
                <a href="{{ route('products.index') }}">المجموعة</a>
                @if($product->category)
                    <span class="crumbs__sep" aria-hidden="true">/</span>
                    <a href="{{ route('products.index', ['category_id' => $product->category->id]) }}">{{ $product->category->name }}</a>
                @endif
                <span class="crumbs__sep" aria-hidden="true">/</span>
                <span class="crumbs__current" aria-current="page">{{ $product->name }}</span>
            </nav>

            <div class="product-detail__layout">
                <figure class="product-detail__media">
                    @if($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                    @else
                        <span class="product-detail__monogram" aria-hidden="true">ص</span>
                    @endif

                    @if($product->category)
                        <figcaption class="product-detail__cat">{{ $product->category->name }}</figcaption>
                    @endif
                </figure>

                <div class="product-detail__info">
                    <span class="eyebrow">قطعة <span class="product-detail__ref" dir="ltr">{{ $reference }}</span></span>
                    <h1 class="product-detail__title">{{ $product->name }}</h1>

                    <p class="product-detail__price">
                        {{ \App\Support\Money::format($product->price) }} <small>ريال</small>
                    </p>

                    <p class="product-detail__stock">
                        @if($product->stock > 0)
                            <span class="badge badge--gold">
                                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                                متوفر: {{ $product->stock }} قطعة
                            </span>
                        @else
                            <span class="badge badge--dark">
                                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                نفدت الكمية
                            </span>
                        @endif
                    </p>

                    <div class="product-detail__desc">
                        @if(filled($product->description))
                            {!! nl2br(e($product->description)) !!}
                        @else
                            <p class="product-detail__desc-empty">لم تُضف تفاصيل لهذه القطعة بعد. تواصل معنا لمعرفة المزيد عنها.</p>
                        @endif
                    </div>

                    <dl class="product-detail__meta">
                        <div>
                            <dt>الفئة</dt>
                            <dd>
                                @if($product->category)
                                    <a href="{{ route('products.index', ['category_id' => $product->category->id]) }}">{{ $product->category->name }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>المرجع</dt>
                            <dd class="product-detail__ref" dir="ltr">{{ $reference }}</dd>
                        </div>
                    </dl>

                    <form action="{{ route('cart.add', $product) }}" method="POST" class="product-detail__actions">
                        @csrf
                        <button type="submit" class="btn btn--gold btn--block" @disabled($product->stock <= 0)>
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            {{ $product->stock > 0 ? 'أضف إلى السلة' : 'نفدت الكمية' }}
                        </button>
                        <a href="{{ route('products.index') }}" class="btn btn--outline btn--block">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            متابعة التصفح
                        </a>
                    </form>

                    <ul class="product-detail__perks">
                        <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> توصيل خلال 24 ساعة داخل المدينة</li>
                        <li><i class="fa-solid fa-box-open" aria-hidden="true"></i> توصيل مجاني للطلبات فوق {{ \App\Services\Cart::FREE_SHIPPING_THRESHOLD }} ريال</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection
