@php($currency = 'ريال')
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طلب #{{ $order->id }}</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; background:#f6f3ec; padding:24px; color:#2b2b2b;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;">
        <h1 style="font-size:20px;margin:0 0 8px;">مرحبًا {{ $order->customer_name }}،</h1>
        <p style="margin:0 0 16px;">
            استلمنا طلبك رقم <strong>#{{ $order->id }}</strong> بتاريخ
            {{ $order->created_at?->format('Y-m-d H:i') }}، وحالته الآن «{{ $order->statusLabel() }}».
        </p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <thead>
                <tr>
                    <th style="text-align:right;border-bottom:1px solid #eee;padding:8px;">القطعة</th>
                    <th style="text-align:center;border-bottom:1px solid #eee;padding:8px;">الكمية</th>
                    <th style="text-align:left;border-bottom:1px solid #eee;padding:8px;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td style="border-bottom:1px solid #f3f3f3;padding:8px;">{{ $item->product_name }}</td>
                        <td style="text-align:center;border-bottom:1px solid #f3f3f3;padding:8px;">{{ $item->quantity }}</td>
                        <td style="text-align:left;border-bottom:1px solid #f3f3f3;padding:8px;">
                            {{ \App\Support\Money::format($item->line_total) }} {{ $currency }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="margin:16px 0 0;font-size:14px;">
            المجموع الفرعي: {{ \App\Support\Money::format($order->subtotal) }} {{ $currency }}<br>
            @if((float) $order->discount > 0)
                الخصم{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}:
                −{{ \App\Support\Money::format($order->discount) }} {{ $currency }}<br>
            @endif
            الشحن: {{ \App\Support\Money::format($order->shipping) }} {{ $currency }}<br>
            <strong>الإجمالي: {{ \App\Support\Money::format($order->total) }} {{ $currency }}</strong>
        </p>

        <p style="margin:16px 0 0;font-size:13px;color:#777;">
            العنوان: {{ $order->city }} — {{ $order->address }}<br>
            للتواصل: {{ config('store.contact.phone') }}
        </p>
    </div>
</body>
</html>
