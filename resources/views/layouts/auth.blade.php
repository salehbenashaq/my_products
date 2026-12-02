<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'تسجيل الدخول — معرض صالح وبابقي')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-body">
    <div class="auth-split">
        <aside class="auth-aside" aria-hidden="true">
            <div class="auth-aside__top">
                <div class="brand">
                    <span class="brand__mark">ص</span>
                    <span class="brand__text">
                        <span class="brand__name">معرض صالح وبابقي</span>
                        <span class="brand__tag">Maison · منتجات فاخرة</span>
                    </span>
                </div>
                <span class="auth-aside__est">EST. 2026</span>
            </div>

            <div class="auth-aside__body">
                <span class="eyebrow">مجموعة مختارة</span>
                <h1>قطعٌ تُختار بعناية،<br>وتُقتنى <em>بذوق</em>.</h1>
                <p>مساحة خاصة لمتابعة مجموعتنا من المنتجات الفاخرة وإدارتها بسهولة وأناقة.</p>

                <ul class="auth-aside__points">
                    <li><i class="fas fa-gem"></i> اختيار منتقى</li>
                    <li><i class="fas fa-hand-sparkles"></i> حرفة أصيلة</li>
                    <li><i class="fas fa-shield-halved"></i> دخول آمن</li>
                </ul>
            </div>

            <div class="auth-aside__foot">
                <span>© {{ date('Y') }} · الصالة الرئيسية</span>
                <span class="auth-aside__rule"></span>
                <span class="auth-aside__latin">MAISON SALAH &amp; BABQI</span>
            </div>

            <span class="auth-aside__seal">ص</span>
        </aside>

        <main class="auth-main">
            <div class="auth-inner">
                <a class="brand auth-brand" href="{{ route('login') }}" aria-label="معرض صالح وبابقي — الصفحة الرئيسية">
                    <span class="brand__mark" aria-hidden="true">ص</span>
                    <span class="brand__text">
                        <span class="brand__name">معرض صالح وبابقي</span>
                        <span class="brand__tag">Maison · منتجات فاخرة</span>
                    </span>
                </a>

                <div class="auth-form">
                    @include('partials.flash')
                    @yield('content')
                </div>
            </div>

            <p class="auth-copyright">© {{ date('Y') }} معرض صالح وبابقي — جميع الحقوق محفوظة.</p>
        </main>
    </div>
</body>
</html>
