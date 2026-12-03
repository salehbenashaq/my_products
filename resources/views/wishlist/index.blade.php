@extends('layouts.app')

@section('title', __('ui.wishlist.title'))

@section('content')
    <section class="cart-page">
        <div class="container">
            <header class="cart-head">
                <span class="eyebrow">{{ __('ui.wishlist.eyebrow') }}</span>
                <h1 class="page-title">{{ __('ui.wishlist.heading') }}</h1>
                <p>{{ __('ui.wishlist.lead') }}</p>
            </header>

            @if($items->isEmpty())
                <div class="empty">
                    <span class="empty__icon" aria-hidden="true"><i class="fa-regular fa-heart"></i></span>
                    <h2>{{ __('ui.wishlist.empty') }}</h2>
                    <p>{{ __('ui.wishlist.empty_hint') }}</p>
                    <div class="btn-row btn-row--center">
                        <a href="{{ route('products.index') }}" class="btn btn--gold">{{ __('ui.common.browse_collection') }}</a>
                    </div>
                </div>
            @else
                <div class="panel">
                    <div class="panel__head">
                        <h2 class="panel__title">{{ __('ui.wishlist.items', ['count' => $items->count()]) }}</h2>
                    </div>
                    <div class="panel__body">
                        @foreach($items as $item)
                            @php($product = $item->product)
                            <article class="cart-item">
                                <div class="cart-item__media">
                                    @if($product->imageUrl())
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->displayName() }}">
                                    @else
                                        <span class="cart-item__monogram" aria-hidden="true">ص</span>
                                    @endif
                                </div>

                                <div class="cart-item__body">
                                    <span class="cart-item__cat">{{ $product->category?->displayName() ?? __('ui.common.gallery_picks') }}</span>
                                    <h3 class="cart-item__title">
                                        <a href="{{ route('products.show', $product) }}">{{ $product->displayName() }}</a>
                                    </h3>
                                    <span class="cart-item__price">
                                        {{ __('ui.cart.per_piece', ['price' => \App\Support\Money::format($product->price)]) }}
                                    </span>
                                </div>

                                <div class="cart-item__controls">
                                    <form action="{{ route('cart.add', $product) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn--outline btn--sm" @disabled($product->stock <= 0)>
                                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                            {{ $product->stock > 0 ? __('ui.common.add_to_cart') : __('ui.common.out_of_stock') }}
                                        </button>
                                    </form>

                                    <form action="{{ route('wishlist.destroy', $product) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn" title="{{ __('ui.cart.remove', ['name' => $product->displayName()]) }}"
                                                aria-label="{{ __('ui.cart.remove', ['name' => $product->displayName()]) }}">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
