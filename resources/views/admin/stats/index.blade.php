@extends('layouts.admin')

@section('title', 'الإحصاءات — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'الإحصاءات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">نظرة عامة</span>
            <h1 class="page-title">الإحصاءات</h1>
            <p class="page-sub">أرقام المتجر الفعلية من قاعدة البيانات، بدون تقديرات.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat">
            <div class="stat__label">إجمالي المبيعات</div>
            <div class="stat__value">{{ \App\Support\Money::format($revenue) }}</div>
            <div class="stat__hint">ريال — بدون الطلبات الملغاة</div>
        </div>
        <div class="stat">
            <div class="stat__label">مبيعات هذا الشهر</div>
            <div class="stat__value">{{ \App\Support\Money::format($monthRevenue) }}</div>
            <div class="stat__hint">{{ now()->translatedFormat('F Y') }}</div>
        </div>
        <div class="stat">
            <div class="stat__label">الطلبات</div>
            <div class="stat__value">{{ $ordersCount }}</div>
            <div class="stat__hint">قيد المراجعة: {{ $byStatus['pending'] ?? 0 }}</div>
        </div>
        <div class="stat">
            <div class="stat__label">المنتجات</div>
            <div class="stat__value">{{ $productsCount }}</div>
            <div class="stat__hint">منخفض المخزون: {{ $lowStock->count() }}</div>
        </div>
        <div class="stat">
            <div class="stat__label">المستخدمون</div>
            <div class="stat__value">{{ $usersCount }}</div>
            <div class="stat__hint">جدد آخر 30 يومًا: {{ $newUsers }}</div>
        </div>
        <div class="stat">
            <div class="stat__label">تقييمات بانتظار المراجعة</div>
            <div class="stat__value">{{ $pendingReviews }}</div>
            <div class="stat__hint"><a href="{{ route('admin.reviews.index') }}">مراجعة التقييمات</a></div>
        </div>
    </div>

    <div class="admin-grid">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">الأكثر مبيعًا</h2>
                <span class="panel__hint">أفضل 5 قطع</span>
            </div>
            <div class="panel__body">
                @if($topProducts->isEmpty())
                    <p class="field__hint">لا توجد مبيعات بعد.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>القطعة</th><th>الكمية المبيعة</th><th>الإيراد</th></tr>
                            </thead>
                            <tbody>
                                @foreach($topProducts as $row)
                                    <tr>
                                        <td>{{ $row->product_name }}</td>
                                        <td>{{ $row->sold }}</td>
                                        <td>{{ \App\Support\Money::format($row->amount) }} ريال</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <aside class="panel">
            <div class="panel__head">
                <h2 class="panel__title">المخزون المنخفض</h2>
                <span class="panel__hint">5 قطع أو أقل</span>
            </div>
            <div class="panel__body">
                @if($lowStock->isEmpty())
                    <p class="field__hint">كل المنتجات لديها مخزون كافٍ.</p>
                @else
                    <ul class="review-list">
                        @foreach($lowStock as $product)
                            <li class="review">
                                <div class="review__head">
                                    <strong>{{ $product->name }}</strong>
                                    <span class="badge {{ $product->stock === 0 ? 'badge--dark' : 'badge--gold' }}">
                                        {{ $product->stock }} قطعة
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </aside>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">آخر الطلبات</h2>
            <a href="{{ route('admin.orders.index') }}" class="btn btn--quiet btn--sm">كل الطلبات</a>
        </div>
        <div class="panel__body">
            @if($recentOrders->isEmpty())
                <p class="field__hint">لا توجد طلبات بعد.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>الطلب</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th></tr>
                        </thead>
                        <tbody>
                            @foreach($recentOrders as $order)
                                <tr>
                                    <td class="cell-main">#{{ $order->id }}</td>
                                    <td>{{ $order->customer_name }}</td>
                                    <td>{{ \App\Support\Money::format($order->total) }} ريال</td>
                                    <td><span class="badge badge--dark">{{ $order->statusLabel() }}</span></td>
                                    <td>{{ $order->created_at?->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">توزيع الطلبات على الحالات</h2>
        </div>
        <div class="panel__body">
            <div class="stats-grid">
                @foreach(\App\Models\Order::STATUSES as $value => $label)
                    <div class="stat">
                        <div class="stat__label">{{ $label }}</div>
                        <div class="stat__value">{{ $byStatus[$value] ?? 0 }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
