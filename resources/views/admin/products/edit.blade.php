@extends('layouts.admin')

@section('title', 'تعديل منتج — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'تعديل منتج')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">المنتجات</span>
            <h1 class="page-title">تعديل «{{ $product->name }}»</h1>
            <p class="page-sub">حدّث بيانات القطعة أو استبدل صورتها.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn--outline">
                <i class="fas fa-arrow-right" aria-hidden="true"></i> رجوع
            </a>
        </div>
    </div>

    <div class="admin-grid">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">بيانات المنتج</h2>
                <span class="panel__hint">#{{ $product->id }}</span>
            </div>
            <div class="panel__body">
                <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="form-grid">
                    @csrf
                    @method('PUT')

                    <div class="field field--full">
                        <label for="name">اسم المنتج</label>
                        <input id="name" type="text" name="name" class="input @error('name') is-invalid @enderror"
                               value="{{ old('name', $product->name) }}" required maxlength="255">
                        @error('name')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="name_en">اسم المنتج بالإنجليزية <span class="label-optional">(اختياري)</span></label>
                        <input id="name_en" type="text" name="name_en" class="input @error('name_en') is-invalid @enderror"
                               value="{{ old('name_en', $product->name_en) }}" maxlength="255" dir="ltr">
                        @error('name_en')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="description">الوصف <span class="label-optional">(اختياري)</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="2000"
                                  class="textarea @error('description') is-invalid @enderror"
                                  placeholder="اكتب وصفاً مختصراً للقطعة: الخامة، المقاس، المناسبة...">{{ old('description', $product->description) }}</textarea>
                        @error('description')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="description_en">الوصف بالإنجليزية <span class="label-optional">(اختياري)</span></label>
                        <textarea id="description_en" name="description_en" rows="3" maxlength="2000"
                                  class="textarea @error('description_en') is-invalid @enderror" dir="ltr">{{ old('description_en', $product->description_en) }}</textarea>
                        @error('description_en')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="price">السعر (ريال)</label>
                        <input id="price" type="number" name="price" class="input @error('price') is-invalid @enderror"
                               value="{{ old('price', $product->price) }}" required step="0.01" min="0" max="9999999" dir="ltr">
                        @error('price')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="stock">الكمية المتاحة</label>
                        <input id="stock" type="number" name="stock" class="input @error('stock') is-invalid @enderror"
                               value="{{ old('stock', $product->stock) }}" required step="1" min="0" max="1000000" dir="ltr">
                        @error('stock')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="category_id">الفئة</label>
                        <select id="category_id" name="category_id" class="select @error('category_id') is-invalid @enderror" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}"
                                    @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="image">تغيير الصورة <span class="label-optional">(اختياري)</span></label>
                        <div class="file-drop">
                            <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"
                                   class="@error('image') is-invalid @enderror">
                            <div class="file-drop__icon" aria-hidden="true"><i class="fas fa-arrows-rotate"></i></div>
                            <div class="file-drop__text">اختر صورة جديدة لاستبدال الحالية</div>
                            <div class="file-drop__meta">اترك الحقل فارغاً للحفاظ على الصورة الحالية</div>
                        </div>
                        @error('image')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="images">إضافة صور للمعرض <span class="label-optional">(اختياري — حتى 6)</span></label>
                        <input id="images" type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple
                               class="@error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                        @error('images')<span class="field__error">{{ $message }}</span>@enderror
                        @error('images.*')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <div class="form-actions">
                            <button type="submit" class="btn btn--gold">
                                <i class="fas fa-check" aria-hidden="true"></i> حفظ التعديلات
                            </button>
                            <a href="{{ route('admin.products.index') }}" class="btn btn--quiet">إلغاء</a>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <aside class="panel">
            <div class="panel__head">
                <h2 class="panel__title">الصورة الحالية</h2>
            </div>
            <div class="panel__body">
                @if($product->imageUrl())
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="image-preview image-preview--fluid">
                @else
                    <div class="image-placeholder image-placeholder--fluid">
                        <i class="fas fa-image" aria-hidden="true"></i>
                    </div>
                @endif
                <p class="field__hint field__hint--spaced">تُستبدل الصورة فقط عند اختيار ملف جديد.</p>
            </div>

            <div class="panel__head">
                <h2 class="panel__title">معرض الصور</h2>
                <span class="panel__hint">{{ $product->images->count() }} صورة</span>
            </div>
            <div class="panel__body">
                @if($product->images->isEmpty())
                    <p class="field__hint">لا توجد صور إضافية. أضفها من حقل «إضافة صور للمعرض».</p>
                @else
                    <div class="product-gallery product-gallery--admin">
                        @foreach($product->images as $image)
                            <figure class="product-gallery__item">
                                @if($image->url())
                                    <img src="{{ $image->url() }}" alt="{{ $product->name }} — صورة {{ $loop->iteration }}">
                                @endif
                                <form action="{{ route('admin.products.images.destroy', [$product, $image]) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--quiet btn--sm">حذف</button>
                                </form>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </aside>
    </div>
@endsection
