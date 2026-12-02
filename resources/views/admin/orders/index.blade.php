@extends('layouts.admin')

@section('title', 'الطلبات — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'الطلبات')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">المتجر</span>
            <h1 class="page-title">الطلبات</h1>
            <p class="page-sub">تابع طلبات العملاء وحدّث حالة كل طلب.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">آخر الطلبات</h2>
            <span class="panel__hint">{{ $orders->total() }} طلب</span>
        </div>

        @if($orders->isEmpty())
            <div class="empty empty--flush">
                <span class="empty__icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                <h3>لا توجد طلبات بعد</h3>
                <p>ستظهر هنا طلبات العملاء فور إتمامها من المتجر.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>الطلب</th>
                            <th>العميل</th>
                            <th>القطع</th>
                            <th>الإجمالي</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td data-label="الطلب" class="cell-main">#{{ $order->id }}</td>
                                <td data-label="العميل">
                                    <div class="cell-inline">
                                        <strong>{{ $order->customer_name }}</strong>
                                        <span class="small" dir="ltr">{{ $order->phone }}</span>
                                    </div>
                                </td>
                                <td data-label="القطع">{{ $order->items_count }}</td>
                                <td data-label="الإجمالي">{{ \App\Support\Money::format($order->total) }} ريال</td>
                                <td data-label="الحالة">
                                    <span class="badge {{ $order->status === 'pending' ? 'badge--gold' : 'badge--dark' }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                </td>
                                <td data-label="التاريخ">{{ $order->created_at?->format('Y-m-d') }}</td>
                                <td class="cell-actions-cell">
                                    <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="cell-inline">
                                        @csrf
                                        @method('PUT')
                                        <select name="status" class="select select--sm" aria-label="حالة الطلب #{{ $order->id }}">
                                            @foreach($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn--outline btn--sm">تحديث</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                {{ $orders->links('partials.pagination') }}
            </div>
        @endif
    </section>
@endsection
