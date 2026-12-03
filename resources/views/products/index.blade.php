@extends('layouts.app')

@section('title', __('ui.products.title'))

@section('content')
    @php
        $activeCategory = $categories->firstWhere('id', (int) request('category_id'));
        $hasFilters = request()->filled('name') || request()->filled('category_id');
        $hasSort = $sort !== 'newest';
    @endphp

    <section class="catalog-page">
        <div class="container">
            <header class="catalog-hero">
                <div class="catalog-hero__copy">
                    <span class="eyebrow">{{ __('ui.products.eyebrow', ['year' => date('Y')]) }}</span>
                    <h1 class="catalog-hero__title">{{ $activeCategory?->displayName() ?? __('ui.common.gallery_picks') }}</h1>
                    <p class="catalog-hero__lead">
                        {{ $activeCategory
                            ? __('ui.products.lead_category', ['category' => $activeCategory->name])
                            : __('ui.products.lead') }}
                    </p>
                    <div class="catalog-hero__actions">
                        <a href="#collection" class="btn btn--gold">
                            <i class="fa-solid fa-arrow-down" aria-hidden="true"></i> {{ __('ui.products.browse_items') }}
                        </a>
                        <a href="{{ route('cart.index') }}" class="btn btn--outline">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> {{ __('ui.products.my_cart') }}
                        </a>
                    </div>
                </div>

                <dl class="catalog-hero__stats">
                    <div>
                        <dt>{{ __('ui.products.stat_items') }}</dt>
                        <dd>{{ $products->total() }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('ui.products.stat_categories') }}</dt>
                        <dd>{{ $categories->count() }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('ui.products.stat_fast_shipping') }}</dt>
                        <dd>24<span>{{ __('ui.products.hour') }}</span></dd>
                    </div>
                </dl>
            </header>

            <div class="catalog-toolbar">
                <form method="GET" action="{{ route('products.index') }}" class="catalog-search" role="search">
                    @if(request()->filled('category_id'))
                        <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                    @endif

                    <span class="catalog-search__field">
                        <label for="name" class="sr-only">{{ __('ui.products.search_label') }}</label>
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input id="name" type="search" name="name" class="input"
                               value="{{ request('name') }}" placeholder="{{ __('ui.products.search_placeholder') }}">
                    </span>

                    <label for="sort" class="sr-only">{{ __('ui.products.sort_label') }}</label>
                    <select id="sort" name="sort" class="select catalog-sort">
                        <option value="newest" @selected($sort === 'newest')>{{ __('ui.products.sort_newest') }}</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>{{ __('ui.products.sort_price_asc') }}</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>{{ __('ui.products.sort_price_desc') }}</option>
                        <option value="name" @selected($sort === 'name')>{{ __('ui.products.sort_name') }}</option>
                    </select>

                    <button type="submit" class="btn btn--dark">{{ __('ui.common.search') }}</button>

                    @if($hasFilters || $hasSort)
                        <a href="{{ route('products.index') }}" class="catalog-search__clear">{{ __('ui.common.clear_all') }}</a>
                    @endif
                </form>

                @if($categories->isNotEmpty())
                    <nav class="catalog-chips" id="categories" aria-label="{{ __('ui.products.filter_label') }}">
                        <a href="{{ route('products.index', array_filter(['name' => request('name'), 'sort' => $sort])) }}"
                           class="chip {{ ! request()->filled('category_id') ? 'is-active' : '' }}">
                            {{ __('ui.common.all') }} <span class="chip__count">{{ $totalProducts }}</span>
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ route('products.index', array_filter(['name' => request('name'), 'sort' => $sort, 'category_id' => $category->id])) }}"
                               class="chip {{ (string) request('category_id') === (string) $category->id ? 'is-active' : '' }}">
                                {{ $category->displayName() }}
                                <span class="chip__count">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @if($products->isEmpty())
                <div class="empty catalog-empty">
                    <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <h2>{{ $hasFilters ? __('ui.products.no_results') : __('ui.products.updating') }}</h2>
                    <p>
                        {{ $hasFilters
                            ? __('ui.products.no_results_hint')
                            : __('ui.products.updating_hint') }}
                    </p>
                    @if($hasFilters)
                        <div class="btn-row btn-row--center">
                            <a href="{{ route('products.index') }}" class="btn btn--gold">{{ __('ui.products.show_all') }}</a>
                        </div>
                    @endif
                </div>
            @else
                <div class="catalog-meta">
                    <p>
                        {!! __('ui.products.showing', [
                            'from' => '<strong>'.$products->firstItem().'</strong>',
                            'to' => '<strong>'.$products->lastItem().'</strong>',
                            'total' => '<strong>'.$products->total().'</strong>',
                        ]) !!}
                    </p>
                    @if($hasFilters)
                        <p class="catalog-meta__filter">
                            <i class="fa-solid fa-filter" aria-hidden="true"></i>
                            {{ $activeCategory?->displayName() ?? __('ui.products.all_categories') }}
                            @if(request()->filled('name')) · «{{ request('name') }}» @endif
                        </p>
                    @endif
                </div>

                <div class="catalog-grid" id="collection">
                    @foreach($products as $product)
                        @php
                            $isNew = $product->created_at && $product->created_at->gte(now()->subDays(30));
                        @endphp
                        <article class="product-card">
                            <div class="product-card__cover">
                                <a class="product-card__hit" href="{{ route('products.show', $product) }}"
                                   aria-label="{{ __('ui.products.card_details', ['name' => $product->displayName()]) }}"></a>

                                @if($product->imageUrl())
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->displayName() }}" loading="lazy">
                                @else
                                    <span class="product-card__monogram" aria-hidden="true">ص</span>
                                @endif

                                <span class="product-card__cat">{{ $product->category?->displayName() ?? __('ui.common.gallery_picks') }}</span>

                                @if($product->stock <= 0)
                                    <span class="product-card__badge product-card__badge--out">{{ __('ui.common.out_of_stock') }}</span>
                                @elseif($isNew)
                                    <span class="product-card__badge">{{ __('ui.common.new') }}</span>
                                @endif

                                <form action="{{ route('cart.add', $product) }}" method="POST" class="product-card__add">
                                    @csrf
                                    <button type="submit" class="btn btn--gold btn--sm btn--block" @disabled($product->stock <= 0)>
                                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                        {{ $product->stock > 0 ? __('ui.common.add_to_cart') : __('ui.common.out_of_stock') }}
                                    </button>
                                </form>
                            </div>

                            <div class="product-card__body">
                                <h2 class="product-card__title">
                                    <a href="{{ route('products.show', $product) }}">{{ $product->displayName() }}</a>
                                </h2>
                                <span class="product-card__stock {{ $product->stock > 0 ? '' : 'is-out' }}">
                                    {{ $product->stock > 0
                                        ? __('ui.products.available', ['count' => $product->stock])
                                        : __('ui.products.out_now') }}
                                </span>
                                <div class="product-card__foot">
                                    <span class="product-card__price">
                                        {{ \App\Support\Money::format($product->price) }} <small>{{ __('ui.common.currency') }}</small>
                                    </span>
                                    <span class="product-card__ref">#{{ str_pad((string) $product->id, 3, '0', STR_PAD_LEFT) }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{ $products->links('partials.pagination') }}
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.catalog-toolbar select').forEach(function (select) {
            select.addEventListener('change', function () {
                if (select.form) select.form.requestSubmit();
            });
        });
    </script>
@endpush
