@extends('layouts.app')

@section('title', 'المجموعة — معرض صالح وبابقي')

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
                    <span class="eyebrow">المجموعة · {{ date('Y') }}</span>
                    <h1 class="catalog-hero__title">{{ $activeCategory?->name ?? 'مختارات المعرض' }}</h1>
                    <p class="catalog-hero__lead">
                        {{ $activeCategory
                            ? 'قطعٌ مختارة من فئة ' . $activeCategory->name . '، بانتظار من يعرف قيمتها.'
                            : 'كل قطعة هنا اختيرت لسبب. تصفّح بهدوء، أضف ما يعجبك إلى سلتك، ودع التفاصيل تتحدث.' }}
                    </p>
                    <div class="catalog-hero__actions">
                        <a href="#collection" class="btn btn--gold">
                            <i class="fa-solid fa-arrow-down" aria-hidden="true"></i> تصفّح القطع
                        </a>
                        <a href="{{ route('cart.index') }}" class="btn btn--outline">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> سلتي
                        </a>
                    </div>
                </div>

                <dl class="catalog-hero__stats">
                    <div>
                        <dt>قطعة معروضة</dt>
                        <dd>{{ $products->total() }}</dd>
                    </div>
                    <div>
                        <dt>فئة</dt>
                        <dd>{{ $categories->count() }}</dd>
                    </div>
                    <div>
                        <dt>توصيل سريع</dt>
                        <dd>24<span>ساعة</span></dd>
                    </div>
                </dl>
            </header>

            <div class="catalog-toolbar">
                <form method="GET" action="{{ route('products.index') }}" class="catalog-search" role="search">
                    @if(request()->filled('category_id'))
                        <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                    @endif

                    <span class="catalog-search__field">
                        <label for="name" class="sr-only">اسم القطعة</label>
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input id="name" type="search" name="name" class="input"
                               value="{{ request('name') }}" placeholder="ابحث عن عطر، ساعة، هدية...">
                    </span>

                    <label for="sort" class="sr-only">ترتيب النتائج</label>
                    <select id="sort" name="sort" class="select catalog-sort">
                        <option value="newest" @selected($sort === 'newest')>الأحدث أولاً</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>السعر: من الأقل</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>السعر: من الأعلى</option>
                        <option value="name" @selected($sort === 'name')>الاسم: أبجديًا</option>
                    </select>

                    <button type="submit" class="btn btn--dark">بحث</button>

                    @if($hasFilters || $hasSort)
                        <a href="{{ route('products.index') }}" class="catalog-search__clear">مسح الكل</a>
                    @endif
                </form>

                @if($categories->isNotEmpty())
                    <nav class="catalog-chips" id="categories" aria-label="تصفية حسب الفئة">
                        <a href="{{ route('products.index', array_filter(['name' => request('name'), 'sort' => $sort])) }}"
                           class="chip {{ ! request()->filled('category_id') ? 'is-active' : '' }}">
                            الكل <span class="chip__count">{{ $totalProducts }}</span>
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ route('products.index', array_filter(['name' => request('name'), 'sort' => $sort, 'category_id' => $category->id])) }}"
                               class="chip {{ (string) request('category_id') === (string) $category->id ? 'is-active' : '' }}">
                                {{ $category->name }}
                                <span class="chip__count">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @if($products->isEmpty())
                <div class="empty catalog-empty">
                    <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <h2>{{ $hasFilters ? 'لا توجد نتائج مطابقة' : 'المجموعة قيد التحديث' }}</h2>
                    <p>
                        {{ $hasFilters
                            ? 'جرّب كلمة بحث أخرى أو اختر فئة مختلفة، أو عُد إلى المجموعة كاملة.'
                            : 'ستظهر القطع هنا فور إضافتها إلى المعرض.' }}
                    </p>
                    @if($hasFilters)
                        <div class="btn-row btn-row--center">
                            <a href="{{ route('products.index') }}" class="btn btn--gold">عرض كل المجموعة</a>
                        </div>
                    @endif
                </div>
            @else
                <div class="catalog-meta">
                    <p>
                        عرض <strong>{{ $products->firstItem() }}–{{ $products->lastItem() }}</strong>
                        من <strong>{{ $products->total() }}</strong> قطعة
                    </p>
                    @if($hasFilters)
                        <p class="catalog-meta__filter">
                            <i class="fa-solid fa-filter" aria-hidden="true"></i>
                            {{ $activeCategory?->name ?? 'كل الفئات' }}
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
                                   aria-label="عرض تفاصيل {{ $product->name }}"></a>

                                @if($product->imageUrl())
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                                @else
                                    <span class="product-card__monogram" aria-hidden="true">ص</span>
                                @endif

                                <span class="product-card__cat">{{ $product->category?->name ?? 'مختارات المعرض' }}</span>

                                @if($product->stock <= 0)
                                    <span class="product-card__badge product-card__badge--out">نفدت الكمية</span>
                                @elseif($isNew)
                                    <span class="product-card__badge">جديد</span>
                                @endif

                                <form action="{{ route('cart.add', $product) }}" method="POST" class="product-card__add">
                                    @csrf
                                    <button type="submit" class="btn btn--gold btn--sm btn--block" @disabled($product->stock <= 0)>
                                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                        {{ $product->stock > 0 ? 'أضف إلى السلة' : 'نفدت الكمية' }}
                                    </button>
                                </form>
                            </div>

                            <div class="product-card__body">
                                <h2 class="product-card__title">
                                    <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                </h2>
                                <span class="product-card__stock {{ $product->stock > 0 ? '' : 'is-out' }}">
                                    {{ $product->stock > 0 ? 'متوفر: '.$product->stock.' قطعة' : 'نفدت الكمية حاليًا' }}
                                </span>
                                <div class="product-card__foot">
                                    <span class="product-card__price">
                                        {{ \App\Support\Money::format($product->price) }} <small>ريال</small>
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
