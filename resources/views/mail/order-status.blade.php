@php($currency = 'ريال')
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تحديث الطلب #{{ $order->id }}</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; background:#f6f3ec; padding:24px; color:#2b2b2b;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;">
        <h1 style="font-size:20px;margin:0 0 8px;">مرحبًا {{ $order->customer_name }}،</h1>
        <p style="margin:0 0 16px;">
            تغيّرت حالة طلبك رقم <strong>#{{ $order->id }}</strong>
            من «{{ $previous }}» إلى «{{ $order->statusLabel() }}».
        </p>

        <p style="margin:0 0 16px;font-size:14px;">
            الإجمالي: <strong>{{ \App\Support\Money::format($order->total) }} {{ $currency }}</strong><br>
            العنوان: {{ $order->city }} — {{ $order->address }}
        </p>

        <p style="margin:0;font-size:13px;color:#777;">
            لأي استفسار: {{ config('store.contact.phone') }} — {{ config('store.contact.email') }}
        </p>
    </div>
</body>
</html>
