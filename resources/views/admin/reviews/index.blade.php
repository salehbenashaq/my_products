@extends('layouts.admin')

@section('title', 'التقييمات — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'التقييمات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">المتجر</span>
            <h1 class="page-title">التقييمات</h1>
            <p class="page-sub">راجع تقييمات المشترين وانشرها أو أخفِها.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">كل التقييمات</h2>
            <span class="panel__hint">{{ $reviews->total() }} تقييم</span>
        </div>

        @if($reviews->isEmpty())
            <div class="empty empty--flush">
                <span class="empty__icon" aria-hidden="true"><i class="fa-star"></i></span>
                <h3>لا توجد تقييمات بعد</h3>
                <p>ستظهر هنا تقييمات المشترين فور إرسالها.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>المنتج</th>
                            <th>المشترٍ</th>
                            <th>التقييم</th>
                            <th>الملاحظة</th>
                            <th>الحالة</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reviews as $review)
                            <tr>
                                <td data-label="المنتج" class="cell-main">{{ $review->product?->name ?? '—' }}</td>
                                <td data-label="المشترٍ">{{ $review->user?->name ?? '—' }}</td>
                                <td data-label="التقييم">{{ $review->rating }} / 5</td>
                                <td data-label="الملاحظة">{{ \Illuminate\Support\Str::limit((string) $review->body, 60) ?: '—' }}</td>
                                <td data-label="الحالة">
                                    <span class="badge {{ $review->approved ? 'badge--gold' : 'badge--dark' }}">
                                        {{ $review->approved ? 'منشور' : 'بانتظار المراجعة' }}
                                    </span>
                                </td>
                                <td class="cell-actions-cell">
                                    <form action="{{ route('admin.reviews.toggle', $review) }}" method="POST" class="cell-inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn--outline btn--sm">
                                            {{ $review->approved ? 'إخفاء' : 'نشر' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="cell-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--quiet btn--sm">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                {{ $reviews->links('partials.pagination') }}
            </div>
        @endif
    </section>
@endsection
