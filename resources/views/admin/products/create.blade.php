@extends('layouts.admin')

@section('title', 'إضافة منتج — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'إضافة منتج')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">المنتجات</span>
            <h1 class="page-title">إضافة منتج جديد</h1>
            <p class="page-sub">أدخل بيانات القطعة وصورتها لعرضها في المتجر.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn--outline">
                <i class="fas fa-arrow-right" aria-hidden="true"></i> رجوع
            </a>
        </div>
    </div>

    @if($categories->isEmpty())
        <div class="alert alert--info alert--spaced">
            <i class="fas fa-circle-info" aria-hidden="true"></i>
            <span>لا توجد فئات بعد. <a href="{{ route('admin.categories.create') }}">أضف فئة أولاً</a> ثم عد لإضافة المنتج.</span>
        </div>
    @endif

    <div class="admin-grid admin-grid--form">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">بيانات المنتج</h2>
                <span class="panel__hint">الحقول المعلّمة مطلوبة</span>
            </div>
            <div class="panel__body">
                <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="form-grid">
                    @csrf

                    <div class="field field--full">
                        <label for="name">اسم المنتج</label>
                        <input id="name" type="text" name="name" class="input @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" required maxlength="255" placeholder="مثال: عطر عود ملكي">
                        @error('name')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="name_en">اسم المنتج بالإنجليزية <span class="label-optional">(اختياري)</span></label>
                        <input id="name_en" type="text" name="name_en" class="input @error('name_en') is-invalid @enderror"
                               value="{{ old('name_en') }}" maxlength="255" placeholder="English product name" dir="ltr">
                        @error('name_en')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="description">الوصف <span class="label-optional">(اختياري)</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="2000"
                                  class="textarea @error('description') is-invalid @enderror"
                                  placeholder="اكتب وصفاً مختصراً للقطعة: الخامة، المقاس، المناسبة...">{{ old('description') }}</textarea>
                        @error('description')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="description_en">الوصف بالإنجليزية <span class="label-optional">(اختياري)</span></label>
                        <textarea id="description_en" name="description_en" rows="3" maxlength="2000"
                                  class="textarea @error('description_en') is-invalid @enderror"
                                  placeholder="English description" dir="ltr">{{ old('description_en') }}</textarea>
                        @error('description_en')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="price">السعر (ريال)</label>
                        <input id="price" type="number" name="price" class="input @error('price') is-invalid @enderror"
                               value="{{ old('price') }}" required step="0.01" min="0" max="9999999" placeholder="0.00" dir="ltr">
                        @error('price')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="stock">الكمية المتاحة</label>
                        <input id="stock" type="number" name="stock" class="input @error('stock') is-invalid @enderror"
                               value="{{ old('stock', 12) }}" required step="1" min="0" max="1000000" dir="ltr">
                        @error('stock')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="category_id">الفئة</label>
                        <select id="category_id" name="category_id" class="select @error('category_id') is-invalid @enderror" required>
                            <option value="">اختر الفئة</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="field__error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field field--full">
                        <label for="image">صورة المنتج</label>
                        <div class="file-drop">
                            <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"
                                   class="@error('image') is-invalid @enderror" required>
                            <div class="file-drop__icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></div>
                            <div class="file-drop__text">اسحب الصورة هنا أو انقر للاختيار</div>
                            <div class="file-drop__meta">JPG أو PNG أو WEBP — بحد أقصى 2 ميجابايت</div>
                        </div>
                        @error('image')<span class="field__error">{{ $message }}</span>@enderror
                        <img id="image-preview" class="image-preview" alt="معاينة الصورة" hidden>
                    </div>

                    <div class="field field--full">
                        <label for="images">صور إضافية للمعرض <span class="label-optional">(اختياري — حتى 6)</span></label>
                        <input id="images" type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple
                               class="@error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                        @error('images')<span class="field__error">{{ $message }}</span>@enderror
                        @error('images.*')<span class="field__error">{{ $message }}</span>@enderror
                        <span class="field__hint">تظهر كل صورة في معرض صفحة المنتج.</span>
                    </div>

                    <div class="field field--full">
                        <div class="form-actions">
                            <button type="submit" class="btn btn--gold">
                                <i class="fas fa-check" aria-hidden="true"></i> حفظ المنتج
                            </button>
                            <a href="{{ route('admin.products.index') }}" class="btn btn--quiet">إلغاء</a>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const imageInput = document.getElementById('image');
        const preview = document.getElementById('image-preview');
        const dropText = document.querySelector('.file-drop__text');

        imageInput?.addEventListener('change', (event) => {
            const [file] = event.target.files;
            if (!file) {
                preview.hidden = true;
                dropText.textContent = 'اسحب الصورة هنا أو انقر للاختيار';
                return;
            }
            dropText.textContent = file.name;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        });
    </script>
@endpush
