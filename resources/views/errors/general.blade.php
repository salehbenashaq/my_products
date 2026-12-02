<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حدث خطأ — معرض صالح وبابقي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="auth-main error-page">
        <div class="error-card">
            <div class="error-card__mark" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></div>
            <h1>حدث خطأ غير متوقع</h1>
            <p>تعذّر إتمام العملية. تم تسجيل المشكلة وسنراجعها في أقرب وقت.</p>
            <div class="btn-row btn-row--center">
                <a href="{{ url('/') }}" class="btn btn--dark">
                    <i class="fas fa-house" aria-hidden="true"></i> الصفحة الرئيسية
                </a>
                <button type="button" class="btn btn--outline" onclick="window.history.back()">
                    <i class="fas fa-arrow-right" aria-hidden="true"></i> رجوع
                </button>
            </div>
        </div>
    </main>
</body>
</html>
