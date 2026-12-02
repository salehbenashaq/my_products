<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لا تملك صلاحية — معرض صالح وبابقي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="auth-main error-page">
        <div class="error-card">
            <div class="error-card__mark" aria-hidden="true"><i class="fas fa-shield-halved"></i></div>
            <span class="eyebrow">403</span>
            <h1>لا تملك صلاحية الوصول</h1>
            <p>هذه الصفحة مخصّصة للمديرين فقط. يمكنك متابعة تصفّح مجموعة المنتجات.</p>
            <div class="btn-row btn-row--center">
                <a href="{{ route('products.index') }}" class="btn btn--dark">
                    <i class="fas fa-gem" aria-hidden="true"></i> عرض المجموعة
                </a>
            </div>
        </div>
    </main>
</body>
</html>
