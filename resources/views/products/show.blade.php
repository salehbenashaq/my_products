@extends('layouts.app')

@section('title', __('ui.show.title', ['name' => $product->displayName()]))

@section('content')
    @php
        $reference = '#' . str_pad((string) $product->id, 3, '0', STR_PAD_LEFT);
    @endphp

    <section class="product-detail">
        <div class="container">
            <nav class="crumbs" aria-label="{{ __('ui.show.crumbs_label') }}">
                <a href="{{ route('products.index') }}">{{ __('ui.show.collection') }}</a>
                @if($product->category)
                    <span class="crumbs__sep" aria-hidden="true">/</span>
                    <a href="{{ route('products.index', ['category_id' => $product->category->id]) }}">{{ $product->category->displayName() }}</a>
                @endif
                <span class="crumbs__sep" aria-hidden="true">/</span>
                <span class="crumbs__current" aria-current="page">{{ $product->displayName() }}</span>
            </nav>

            <div class="product-detail__layout">
                <figure class="product-detail__media">
                    @if($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->displayName() }}">
                    @else
                        <span class="product-detail__monogram" aria-hidden="true">ص</span>
                    @endif

                    @if($product->category)
                        <figcaption class="product-detail__cat">{{ $product->category->displayName() }}</figcaption>
                    @endif
                </figure>

                @php($gallery = $product->imageUrls())
                @if(count($gallery) > 1)
                    <div class="product-gallery" aria-label="{{ __('ui.show.gallery_label', ['name' => $product->displayName()]) }}">
                        @foreach($gallery as $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="product-gallery__item">
                                <img src="{{ $url }}" alt="{{ __('ui.show.image_alt', ['name' => $product->displayName(), 'number' => $loop->iteration]) }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="product-detail__info">
                    <span class="eyebrow">{{ __('ui.show.piece') }} <span class="product-detail__ref" dir="ltr">{{ $reference }}</span></span>
                    <h1 class="product-detail__title">{{ $product->displayName() }}</h1>

                    <p class="product-detail__price">
                        {{ \App\Support\Money::format($product->price) }} <small>{{ __('ui.common.currency') }}</small>
                    </p>

                    <p class="product-detail__stock">
                        @if($product->stock > 0)
                            <span class="badge badge--gold">
                                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                                {{ __('ui.show.available', ['count' => $product->stock]) }}
                            </span>
                        @else
                            <span class="badge badge--dark">
                                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                {{ __('ui.show.out') }}
                            </span>
                        @endif
                    </p>

                    <div class="product-detail__desc">
                        @if(filled($product->displayDescription()))
                            {!! nl2br(e($product->displayDescription())) !!}
                        @else
                            <p class="product-detail__desc-empty">{{ __('ui.show.no_description') }}</p>
                        @endif
                    </div>

                    <dl class="product-detail__meta">
                        <div>
                            <dt>{{ __('ui.show.category') }}</dt>
                            <dd>
                                @if($product->category)
                                    <a href="{{ route('products.index', ['category_id' => $product->category->id]) }}">{{ $product->category->displayName() }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>{{ __('ui.common.reference') }}</dt>
                            <dd class="product-detail__ref" dir="ltr">{{ $reference }}</dd>
                        </div>
                    </dl>

                    <form action="{{ route('cart.add', $product) }}" method="POST" class="product-detail__actions">
                        @csrf
                        <button type="submit" class="btn btn--gold btn--block" @disabled($product->stock <= 0)>
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            {{ $product->stock > 0 ? __('ui.common.add_to_cart') : __('ui.common.out_of_stock') }}
                        </button>
                        <a href="{{ route('products.index') }}" class="btn btn--outline btn--block">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            {{ __('ui.common.continue_browsing') }}
                        </a>
                    </form>

                    <form action="{{ route('wishlist.toggle', $product) }}" method="POST" class="product-detail__actions">
                        @csrf
                        <button type="submit" class="btn btn--quiet btn--block">
                            <i class="fa-{{ $inWishlist ? 'solid' : 'regular' }} fa-heart" aria-hidden="true"></i>
                            {{ $inWishlist ? __('ui.show.wishlist_remove') : __('ui.show.wishlist_add') }}
                        </button>
                    </form>

                    <ul class="product-detail__perks">
                        <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> {{ __('ui.show.perk_shipping') }}</li>
                        <li><i class="fa-solid fa-box-open" aria-hidden="true"></i> {{ __('ui.show.perk_free_shipping', ['amount' => \App\Services\Cart::FREE_SHIPPING_THRESHOLD]) }}</li>
                    </ul>
                </div>
            </div>

            <section class="panel product-reviews" id="reviews">
                <div class="panel__head">
                    <h2 class="panel__title">
                        {{ __('ui.reviews.heading') }}
                        @if($averageRating > 0)
                            <span class="badge badge--gold">{{ $averageRating }} / 5</span>
                        @endif
                    </h2>
                    <span class="panel__hint">{{ __('ui.reviews.count', ['count' => $reviews->count()]) }}</span>
                </div>

                <div class="panel__body">
                    @if($reviews->isEmpty())
                        <p class="field__hint">{{ __('ui.reviews.empty') }}</p>
                    @else
                        <ul class="review-list">
                            @foreach($reviews as $review)
                                <li class="review">
                                    <div class="review__head">
                                        <strong>{{ $review->user?->name ?? __('ui.common.buyer') }}</strong>
                                        <span class="review__stars" aria-label="{{ __('ui.reviews.aria', ['rating' => $review->rating]) }}">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                                            @endfor
                                        </span>
                                        <span class="small">{{ $review->created_at?->format('Y-m-d') }}</span>
                                    </div>
                                    @if(filled($review->body))
                                        <p>{{ $review->body }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <form action="{{ route('reviews.store', $product) }}" method="POST" class="form-grid review-form">
                        @csrf
                        <div class="field">
                            <label for="rating">{{ __('ui.reviews.your_rating') }}</label>
                            <select id="rating" name="rating" class="select @error('rating') is-invalid @enderror" required>
                                @for($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}" @selected((string) old('rating') === (string) $i)>
                                        {{ $i }} {{ $i === 1 ? __('ui.reviews.star') : __('ui.reviews.stars') }}
                                    </option>
                                @endfor
                            </select>
                            @error('rating')<span class="field__error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field field--full">
                            <label for="body">{{ __('ui.reviews.note') }}</label>
                            <textarea id="body" name="body" class="textarea @error('body') is-invalid @enderror"
                                      rows="3" maxlength="1000"
                                      placeholder="{{ __('ui.reviews.note_placeholder') }}">{{ old('body') }}</textarea>
                            @error('body')<span class="field__error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field field--full">
                            <button type="submit" class="btn btn--gold">
                                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ __('ui.reviews.submit') }}
                            </button>
                            <span class="field__hint">{{ __('ui.reviews.moderation') }}</span>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </section>
@endsection
