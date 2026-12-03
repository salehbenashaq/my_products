@extends('layouts.app')

@section('title', __('ui.orders.show_title', ['id' => $order->id]))

@section('content')
    <section class="order-page">
        <div class="container">
            <article class="order-card">
                <span class="order-success__icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>

                <h1>{{ __('ui.orders.show_heading') }} <span dir="ltr">#{{ $order->id }}</span></h1>
                <p>{{ __('ui.orders.contact', ['phone' => $order->phone]) }}</p>

                <dl class="order-meta">
                    <div>
                        <dt>{{ __('ui.orders.status') }}</dt>
                        <dd><span class="badge badge--gold">{{ $order->statusLabel() }}</span></dd>
                    </div>
                    <div>
                        <dt>{{ __('ui.orders.city') }}</dt>
                        <dd>{{ $order->city }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('ui.orders.date') }}</dt>
                        <dd>{{ $order->created_at?->locale(app()->getLocale())->translatedFormat('j F Y') }}</dd>
                    </div>
                </dl>

                <div class="order-items">
                    @foreach($order->items as $item)
                        <div class="order-item">
                            <span>
                                {{ $item->product_name }}
                                <small>× {{ $item->quantity }} · {{ \App\Support\Money::format($item->unit_price) }} {{ __('ui.common.currency') }}</small>
                            </span>
                            <span>{{ \App\Support\Money::format($item->line_total) }} {{ __('ui.common.currency') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="cart-summary__rows order-rows">
                    <div class="cart-summary__row">
                        <span>{{ __('ui.common.subtotal') }}</span>
                        <span>{{ \App\Support\Money::format($order->subtotal) }} {{ __('ui.common.currency') }}</span>
                    </div>
                    @if((float) $order->discount > 0)
                        <div class="cart-summary__row">
                            <span>{{ __('ui.checkout.coupon') }}@if($order->coupon_code) · <span dir="ltr">{{ $order->coupon_code }}</span>@endif</span>
                            <span>−{{ \App\Support\Money::format($order->discount) }} {{ __('ui.common.currency') }}</span>
                        </div>
                    @endif
                    <div class="cart-summary__row">
                        <span>{{ __('ui.common.shipping') }}</span>
                        <span>{{ (float) $order->shipping > 0 ? \App\Support\Money::format($order->shipping).' '.__('ui.common.currency') : __('ui.common.free') }}</span>
                    </div>
                </div>

                <div class="cart-summary__total">
                    <span>{{ __('ui.common.total') }}</span>
                    <strong>{{ \App\Support\Money::format($order->total) }} <small>{{ __('ui.common.currency') }}</small></strong>
                </div>

                <div class="order-address">
                    <span class="eyebrow">{{ __('ui.orders.delivery_address') }}</span>
                    <p>{{ $order->address }} — {{ $order->city }}</p>
                    @if($order->notes)
                        <p class="order-address__note">{{ __('ui.orders.notes', ['notes' => $order->notes]) }}</p>
                    @endif
                </div>

                <div class="btn-row order-actions">
                    <a href="{{ route('products.index') }}" class="btn btn--gold">{{ __('ui.common.continue_browsing') }}</a>
                    <a href="{{ route('cart.index') }}" class="btn btn--outline">{{ __('ui.orders.view_cart') }}</a>
                </div>

                @if($order->canBeCancelledBy(auth()->user()))
                    <form action="{{ route('orders.cancel', $order) }}" method="POST" class="order-cancel">
                        @csrf
                        <button type="submit" class="btn btn--quiet">
                            <i class="fa-solid fa-ban" aria-hidden="true"></i> {{ __('ui.orders.cancel') }}
                        </button>
                        <span class="field__hint">{{ __('ui.orders.cancel_note') }}</span>
                    </form>
                @endif
            </article>
        </div>
    </section>
@endsection
