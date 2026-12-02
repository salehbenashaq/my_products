@extends('layouts.admin')

@section('title', 'المنتجات — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'المنتجات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">نظرة عامة</span>
            <h1 class="page-title">المنتجات</h1>
            <p class="page-sub">إدارة قطع المعرض، أسعارها وفئاتها.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.categories.create') }}" class="btn btn--outline">
                <i class="fas fa-layer-group" aria-hidden="true"></i> الفئات
            </a>
            <a href="{{ route('admin.products.create') }}" class="btn btn--gold">
                <i class="fas fa-plus" aria-hidden="true"></i> منتج جديد
            </a>
        </div>
    </div>

    <div class="stats">
        <div class="stat">
            <span class="stat__icon" aria-hidden="true"><i class="fas fa-box-open"></i></span>
            <div class="stat__label">إجمالي المنتجات</div>
            <div class="stat__value">{{ $products->total() }}</div>
        </div>
        <div class="stat">
            <span class="stat__icon" aria-hidden="true"><i class="fas fa-layer-group"></i></span>
            <div class="stat__label">عدد الفئات</div>
            <div class="stat__value">{{ $categoriesCount }}</div>
        </div>
        <div class="stat">
            <span class="stat__icon" aria-hidden="true"><i class="fas fa-user-shield"></i></span>
            <div class="stat__label">الأعضاء</div>
            <div class="stat__value">{{ $usersCount }}</div>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">قائمة المنتجات</h2>
            <span class="panel__hint">{{ $products->total() }} قطعة</span>
        </div>

        @if($products->isEmpty())
            <div class="empty empty--flush">
                <div class="empty__icon" aria-hidden="true"><i class="fas fa-box-open"></i></div>
                <h3>لا توجد منتجات بعد</h3>
                <p>أضف أول قطعة لتظهر في واجهة المتجر.</p>
                <a href="{{ route('admin.products.create') }}" class="btn btn--gold">إضافة أول منتج</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col">المنتج</th>
                            <th scope="col">السعر</th>
                            <th scope="col">الفئة</th>
                            <th scope="col">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            <tr>
                                <td class="cell-main">
                                    <div class="cell-inline">
                                        @if($product->imageUrl())
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="thumb" loading="lazy">
                                        @else
                                            <div class="thumb thumb--empty" aria-hidden="true"><i class="fas fa-image"></i></div>
                                        @endif
                                        <div>
                                            <div class="cell-title">{{ $product->name }}</div>
                                            <div class="cell-muted">#{{ $product->id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="السعر"><span class="price">{{ number_format((float) $product->price, 2) }} <small>ريال</small></span></td>
                                <td data-label="الفئة"><span class="badge">{{ $product->category?->name ?? 'بدون فئة' }}</span></td>
                                <td class="cell-actions-cell">
                                    <div class="cell-actions">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn--outline btn--sm">
                                            <i class="fas fa-pen" aria-hidden="true"></i> تعديل
                                        </a>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                              onsubmit="return confirm('سيتم حذف «{{ $product->name }}» نهائياً. هل تريد المتابعة؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm">
                                                <i class="fas fa-trash" aria-hidden="true"></i> حذف
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                {{ $products->links('partials.pagination') }}
            </div>
        @endif
    </section>
@endsection
