@extends('layouts.app')

@section('title', __('ui.checkout.title'))

@section('content')
    <section class="checkout-page">
        <div class="container">
            <header class="cart-head">
                <span class="eyebrow">{{ __('ui.checkout.eyebrow') }}</span>
                <h1 class="page-title">{{ __('ui.checkout.heading') }}</h1>
                <p>{{ __('ui.checkout.lead') }}</p>
            </header>

            <div class="checkout-layout">
                <section class="panel">
                    <div class="panel__head">
                        <h2 class="panel__title">{{ __('ui.checkout.delivery') }}</h2>
                        <span class="panel__hint">{{ __('ui.checkout.hint') }}</span>
                    </div>
                    <div class="panel__body">
                        <form action="{{ route('checkout.store') }}" method="POST" class="form-grid">
                            @csrf
                            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

                            <div class="field">
                                <label for="customer_name">{{ __('ui.checkout.full_name') }}</label>
                                <input id="customer_name" type="text" name="customer_name"
                                       class="input @error('customer_name') is-invalid @enderror"
                                       value="{{ old('customer_name', auth()->user()->name) }}" required maxlength="120">
                                @error('customer_name')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field">
                                <label for="phone">{{ __('ui.checkout.phone') }}</label>
                                <input id="phone" type="tel" name="phone"
                                       class="input @error('phone') is-invalid @enderror"
                                       value="{{ old('phone') }}" required maxlength="32"
                                       placeholder="05xxxxxxxx" dir="ltr">
                                @error('phone')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field">
                                <label for="city">{{ __('ui.checkout.city') }}</label>
                                <input id="city" type="text" name="city"
                                       class="input @error('city') is-invalid @enderror"
                                       value="{{ old('city') }}" required maxlength="120"
                                       placeholder="{{ __('ui.checkout.city_placeholder') }}">
                                @error('city')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <label for="address">{{ __('ui.checkout.address') }}</label>
                                <input id="address" type="text" name="address"
                                       class="input @error('address') is-invalid @enderror"
                                       value="{{ old('address') }}" required maxlength="500"
                                       placeholder="{{ __('ui.checkout.address_placeholder') }}">
                                @error('address')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field">
                                <label for="coupon_code">{{ __('ui.checkout.coupon') }}</label>
                                <input id="coupon_code" type="text" name="coupon_code"
                                       class="input @error('coupon_code') is-invalid @enderror"
                                       value="{{ old('coupon_code') }}" maxlength="50"
                                       placeholder="{{ __('ui.checkout.coupon_placeholder') }}" dir="ltr" autocapitalize="characters">
                                @error('coupon_code')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <label for="notes">{{ __('ui.checkout.notes') }}</label>
                                <textarea id="notes" name="notes" class="textarea" rows="3" maxlength="1000"
                                          placeholder="{{ __('ui.checkout.notes_placeholder') }}">{{ old('notes') }}</textarea>
                                @error('notes')<span class="field__error">{{ $message }}</span>@enderror
                            </div>

                            <div class="field field--full">
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--gold">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ __('ui.checkout.confirm') }}
                                    </button>
                                    <a href="{{ route('cart.index') }}" class="btn btn--quiet">{{ __('ui.checkout.back_to_cart') }}</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>

                <aside class="cart-summary">
                    <h2>{{ __('ui.cart.summary') }}</h2>

                    <div class="checkout-summary__items">
                        @foreach($lines as $line)
                            <div class="checkout-summary__item">
                                <span><strong>{{ $line['product']->name }}</strong> × {{ $line['quantity'] }}</span>
                                <span>{{ \App\Support\Money::format($line['line_total']) }} {{ __('ui.common.currency') }}</span>
                            </div>
                        @endforeach
                    </div>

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

                    <div class="cart-summary__total">
                        <span>{{ __('ui.common.total') }}</span>
                        <strong>{{ \App\Support\Money::format($total) }} <small>{{ __('ui.common.currency') }}</small></strong>
                    </div>

                    <p class="checkout-note">
                        <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                        {{ __('ui.checkout.cod') }}
                    </p>
                    <p class="checkout-note">
                        <i class="fa-solid fa-tag" aria-hidden="true"></i>
                        {{ __('ui.checkout.coupon_note') }}
                    </p>
                </aside>
            </div>
        </div>
    </section>
@endsection
