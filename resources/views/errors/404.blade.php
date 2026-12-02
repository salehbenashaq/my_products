<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الصفحة غير موجودة — معرض صالح وبابقي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="auth-main error-page">
        <div class="error-card">
            <div class="error-card__mark error-card__mark--gold" aria-hidden="true">
                <i class="fas fa-compass"></i>
            </div>
            <span class="eyebrow">404</span>
            <h1>الصفحة غير موجودة</h1>
            <p>الرابط الذي فتحته لم يعد متاحًا أو تمت إزالة المحتوى.</p>
            <div class="btn-row btn-row--center">
                <a href="{{ url('/') }}" class="btn btn--dark">
                    <i class="fas fa-house" aria-hidden="true"></i> العودة إلى المعرض
                </a>
            </div>
        </div>
    </main>
</body>
</html>
