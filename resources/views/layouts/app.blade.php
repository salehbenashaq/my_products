<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'معرض صالح وبابقي')</title>
    <meta name="description" content="معرض صالح وبابقي — مجموعة مختارة من المنتجات الفاخرة.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="storefront-body">
    <a class="skip-link" href="#main">تجاوز إلى المحتوى</a>

    @php($cartCount = app(\App\Services\Cart::class)->count())

    <header class="site-header" id="siteHeader">
        <div class="store-bar">
            <div class="container store-bar__inner">
                <span class="store-bar__item">
                    <i class="fa-solid fa-gem" aria-hidden="true"></i>
                    مجموعة {{ date('Y') }} — قطع منتقاة بعناية
                </span>
                <span class="store-bar__item store-bar__item--latin">EST. 2026 · MAISON SALAH &amp; BABQI</span>
            </div>
        </div>

        <div class="container site-header__inner">
            <a class="brand" href="{{ route('products.index') }}" aria-label="معرض صالح وبابقي — الصفحة الرئيسية">
                <span class="brand__mark" aria-hidden="true">ص</span>
                <span class="brand__text">
                    <span class="brand__name">معرض صالح وبابقي</span>
                    <span class="brand__tag">Maison · منتجات فاخرة</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="التنقل الرئيسي">
                <a href="{{ route('products.index') }}#collection" class="{{ request()->routeIs('products.*') ? 'is-active' : '' }}">المجموعة</a>
                <a href="{{ route('products.index') }}#categories">الفئات</a>
                <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'is-active' : '' }}">طلباتي</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.*') ? 'is-active' : '' }}">لوحة الإدارة</a>
                @endif
            </nav>

            <div class="site-actions">
                <a class="cart-link" href="{{ route('cart.index') }}" aria-label="سلة المشتريات">
                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                    <span class="cart-link__label">السلة</span>
                    @if($cartCount > 0)
                        <span class="cart-link__count">{{ $cartCount }}</span>
                    @endif
                </a>

                <span class="user-pill" title="{{ auth()->user()->email }}">
                    <span class="user-pill__avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                    @if(auth()->user()->isAdmin())
                        <span class="badge badge--gold">مدير</span>
                    @endif
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="icon-btn" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                        <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main id="main">
        <div class="container flash-slot">
            @include('partials.flash')
        </div>
        @yield('content')
    </main>

    <footer class="site-footer">
        <span class="site-footer__watermark" aria-hidden="true">ص</span>
        <div class="container">
            <div class="site-footer__ornament" aria-hidden="true">
                <span></span>
                <i class="fa-solid fa-gem"></i>
                <span></span>
            </div>

            <div class="site-footer__grid">
                <div class="site-footer__brand">
                    <a class="brand" href="{{ route('products.index') }}">
                        <span class="brand__mark" aria-hidden="true">ص</span>
                        <span class="brand__text">
                            <span class="brand__name">معرض صالح وبابقي</span>
                            <span class="brand__tag">MAISON · منتجات فاخرة</span>
                        </span>
                    </a>
                    <p>مجموعة منتقاة بعناية من القطع الفاخرة، تجمع بين الحرفة الأصيلة والذوق المعاصر.</p>
                </div>

                <nav class="site-footer__nav" aria-label="روابط التذييل">
                    <span class="eyebrow">تصفّح</span>
                    <a href="{{ route('products.index') }}#collection">المجموعة</a>
                    <a href="{{ route('products.index') }}#categories">الفئات</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.products.index') }}">لوحة الإدارة</a>
                    @endif
                </nav>

                <nav class="site-footer__nav" aria-label="صفحات المعرض">
                    <span class="eyebrow">المعرض</span>
                    <a href="{{ route('pages.about') }}">عن المعرض</a>
                    <a href="{{ route('pages.shipping') }}">الشحن والاستبدال</a>
                    <a href="{{ route('pages.privacy') }}">الخصوصية</a>
                    <a href="{{ route('pages.contact') }}">اتصل بنا</a>
                </nav>

                <div class="site-footer__contact">
                    <span class="eyebrow">تواصل</span>

                    <ul class="footer-contact">
                        <li>
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            <span>{{ config('store.contact.address') }}</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                            <span class="ltr-value">{{ config('store.contact.phone') }}</span>
                        </li>
                        <li>
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span class="ltr-value">{{ config('store.contact.whatsapp') }}</span>
                        </li>
                        <li>
                            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                            <span class="ltr-value">{{ config('store.contact.email') }}</span>
                        </li>
                        <li>
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            <span>{{ config('store.contact.hours') }}</span>
                        </li>
                    </ul>

                    <div class="footer-social">
                        <span class="footer-social__item">
                            <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                            <span class="sr-only">إنستغرام</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-snapchat" aria-hidden="true"></i>
                            <span class="sr-only">سناب شات</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-tiktok" aria-hidden="true"></i>
                            <span class="sr-only">تيك توك</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-x-twitter" aria-hidden="true"></i>
                            <span class="sr-only">إكس</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="site-footer__bottom">
                <span>© {{ date('Y') }} معرض صالح وبابقي. جميع الحقوق محفوظة.</span>
                <span class="site-footer__sign">صُنع بعناية <i class="fa-solid fa-gem" aria-hidden="true"></i></span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var header = document.getElementById('siteHeader');
            if (!header) return;
            var onScroll = function () {
                header.classList.toggle('is-scrolled', window.scrollY > 12);
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        })();
    </script>

    @stack('scripts')
</body>
</html>
