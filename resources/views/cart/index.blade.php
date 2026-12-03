@extends('layouts.app')

@section('title', __('ui.cart.title'))

@section('content')
    <section class="cart-page">
        <div class="container">
            <header class="cart-head">
                <span class="eyebrow">{{ __('ui.cart.eyebrow') }}</span>
                <h1 class="page-title">{{ __('ui.cart.heading') }}</h1>
                <p>{{ __('ui.cart.lead') }}</p>
            </header>

            @if(! empty($shortages) && ! session('error'))
                <div class="alerts" role="alert">
                    @foreach($shortages as $shortage)
                        <div class="alert alert--error">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <span>
                                {{ __('ui.cart.shortage', [
                                    'name' => $shortage['product']->name,
                                    'requested' => $shortage['requested'],
                                    'available' => $shortage['available'],
                                ]) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(empty($lines))
                <div class="empty">
                    <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></span>
                    <h2>{{ __('ui.cart.empty') }}</h2>
                    <p>{{ __('ui.cart.empty_hint') }}</p>
                    <div class="btn-row btn-row--center">
                        <a href="{{ route('products.index') }}" class="btn btn--gold">{{ __('ui.common.browse_collection') }}</a>
                    </div>
                </div>
            @else
                <div class="cart-layout">
                    <section class="panel cart-list">
                        <div class="panel__head">
                            <h2 class="panel__title">{{ __('ui.cart.items', ['count' => count($lines)]) }}</h2>
                            <form action="{{ route('cart.clear') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--quiet btn--sm">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i> {{ __('ui.cart.clear') }}
                                </button>
                            </form>
                        </div>

                        <div class="panel__body">
                            @foreach($lines as $line)
                                @php($product = $line['product'])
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
                                        <h3 class="cart-item__title">{{ $product->displayName() }}</h3>
                                        <span class="cart-item__price">
                                            {{ __('ui.cart.per_piece', ['price' => \App\Support\Money::format($product->price)]) }}
                                        </span>
                                    </div>

                                    <div class="cart-item__controls">
                                        <div class="qty">
                                            <form action="{{ route('cart.update', $product) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ $line['quantity'] - 1 }}">
                                                <button type="submit" aria-label="{{ __('ui.cart.decrease', ['name' => $product->displayName()]) }}">−</button>
                                            </form>
                                            <span class="qty__value">{{ $line['quantity'] }}</span>
                                            <form action="{{ route('cart.update', $product) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ $line['quantity'] + 1 }}">
                                                <button type="submit" aria-label="{{ __('ui.cart.increase', ['name' => $product->displayName()]) }}">+</button>
                                            </form>
                                        </div>

                                        <span class="cart-item__line">
                                            {{ \App\Support\Money::format($line['line_total']) }} {{ __('ui.common.currency') }}
                                        </span>

                                        <form action="{{ route('cart.remove', $product) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn cart-item__remove"
                                                    title="{{ __('ui.cart.remove', ['name' => $product->displayName()]) }}"
                                                    aria-label="{{ __('ui.cart.remove_from_cart', ['name' => $product->displayName()]) }}">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>

                    <aside class="cart-summary">
                        <h2>{{ __('ui.cart.summary') }}</h2>

                        <div class="cart-summary__rows">
                            <div class="cart-summary__row">
                                <span>{{ __('ui.common.subtotal') }}</span>
                                <span>{{ \App\Support\Money::format($subtotal) }} {{ __('ui.common.currency') }}</span>
                            </div>
                            <div class="cart-summary__row">
                                <span>{{ __('ui.common.shipping') }}</span>
                                <span>{{ $shipping > 0 ? \App\Support\Money::format($shipping).' '.__('ui.common.currency') : __('ui.common.free') }}</span>
                            </div>
                        </div>

                        @if($shipping > 0)
                            <p class="cart-summary__note">
                                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                {{ __('ui.cart.free_shipping_hint', ['amount' => \App\Support\Money::format(\App\Services\Cart::FREE_SHIPPING_THRESHOLD - $subtotal)]) }}
                            </p>
                        @else
                            <p class="cart-summary__note">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                {{ __('ui.cart.free_shipping_ok') }}
                            </p>
                        @endif

                        <div class="cart-summary__total">
                            <span>{{ __('ui.common.total') }}</span>
                            <strong>{{ \App\Support\Money::format($total) }} <small>{{ __('ui.common.currency') }}</small></strong>
                        </div>

                        @if(empty($shortages))
                            <a href="{{ route('checkout.create') }}" class="btn btn--gold btn--block">
                                <i class="fa-solid fa-lock" aria-hidden="true"></i> {{ __('ui.cart.checkout') }}
                            </a>
                        @else
                            <button type="button" class="btn btn--gold btn--block" disabled>
                                <i class="fa-solid fa-lock" aria-hidden="true"></i> {{ __('ui.cart.fix_quantities') }}
                            </button>
                        @endif
                        <a href="{{ route('products.index') }}" class="btn btn--quiet btn--block">{{ __('ui.common.continue_browsing') }}</a>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
