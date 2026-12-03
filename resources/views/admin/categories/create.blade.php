@extends('layouts.admin')

@section('title', 'الفئات — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'الفئات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">التنظيم</span>
            <h1 class="page-title">الفئات</h1>
            <p class="page-sub">نظّم قطع المعرض ضمن فئات واضحة.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.create') }}" class="btn btn--gold">
                <i class="fas fa-plus" aria-hidden="true"></i> منتج جديد
            </a>
        </div>
    </div>

    <div class="admin-grid">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">إضافة فئة</h2>
                <span class="panel__hint">اسم فريد</span>
            </div>
            <div class="panel__body">
                <form action="{{ route('admin.categories.store') }}" method="POST" class="form-grid">
                    @csrf
                    <div class="field field--full">
                        <label for="name">اسم الفئة</label>
                        <input id="name" type="text" name="name" class="input @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" required maxlength="255" placeholder="مثال: عطور">
                        @error('name')<span class="field__error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--full">
                        <label for="name_en">اسم الفئة بالإنجليزية <span class="label-optional">(اختياري)</span></label>
                        <input id="name_en" type="text" name="name_en" class="input @error('name_en') is-invalid @enderror"
                               value="{{ old('name_en') }}" maxlength="255" placeholder="Perfumes" dir="ltr">
                        @error('name_en')<span class="field__error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--full">
                        <div class="form-actions">
                            <button type="submit" class="btn btn--gold">
                                <i class="fas fa-check" aria-hidden="true"></i> حفظ الفئة
                            </button>
                            <a href="{{ route('admin.products.index') }}" class="btn btn--quiet">إلغاء</a>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">الفئات الحالية</h2>
                <span class="panel__hint">{{ $categories->count() }} فئة</span>
            </div>

            @if($categories->isEmpty())
                <div class="empty empty--flush empty--compact">
                    <div class="empty__icon" aria-hidden="true"><i class="fas fa-folder-open"></i></div>
                    <h3>لا توجد فئات</h3>
                    <p>أضف أول فئة من النموذج المجاور.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th scope="col">الفئة</th>
                                <th scope="col">المنتجات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $category)
                                <tr>
                                    <td><span class="cell-title">{{ $category->name }}</span></td>
                                    <td><span class="badge">{{ $category->products_count }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
