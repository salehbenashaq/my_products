@extends('layouts.app')

@section('title', __('ui.orders.title'))

@section('content')
    <section class="cart-page orders-page">
        <div class="container">
            <div class="orders-shell">
                <header class="cart-head">
                    <span class="eyebrow">{{ __('ui.orders.eyebrow') }}</span>
                    <h1 class="page-title">{{ __('ui.orders.heading') }}</h1>
                    <p>{{ __('ui.orders.lead') }}</p>
                </header>

                @if($orders->isEmpty())
                    <div class="empty">
                        <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                        <h2>{{ __('ui.orders.empty') }}</h2>
                        <p>{{ __('ui.orders.empty_hint') }}</p>
                        <div class="btn-row btn-row--center">
                            <a href="{{ route('products.index') }}" class="btn btn--gold">{{ __('ui.common.browse_collection') }}</a>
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
                                        {{ $order->created_at?->locale(app()->getLocale())->translatedFormat('j F Y') }}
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
                                        <span class="order-chip order-chip--more">{{ __('ui.orders.more_items', ['count' => $order->items->count() - 4]) }}</span>
                                    @endif
                                </div>

                                <footer class="order-row__foot">
                                    <span class="order-row__count">
                                        {{ __('ui.orders.pieces', ['count' => $order->items->sum('quantity')]) }}
                                    </span>

                                    <span class="order-row__total">
                                        {{ __('ui.common.total') }}
                                        <strong>{{ \App\Support\Money::format($order->total) }} <small>{{ __('ui.common.currency') }}</small></strong>
                                    </span>

                                    <a href="{{ route('orders.show', $order) }}" class="btn btn--outline btn--sm">
                                        {{ __('ui.orders.details') }}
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
