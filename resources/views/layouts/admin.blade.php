<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة الإدارة — معرض صالح وبابقي')</title>
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin-body">
    <a class="skip-link" href="#main">تجاوز إلى المحتوى</a>

    <div class="admin-shell">
        <aside class="admin-side">
            <a class="brand" href="{{ route('admin.products.index') }}">
                <span class="brand__mark" aria-hidden="true">ص</span>
                <span class="brand__text">
                    <span class="brand__name">معرض صالح وبابقي</span>
                    <span class="brand__tag">Admin Suite</span>
                </span>
            </a>

            <nav class="admin-nav" aria-label="تنقل لوحة الإدارة">
                <span class="admin-nav__label">الإدارة</span>
                <a href="{{ route('admin.stats.index') }}" class="{{ request()->routeIs('admin.stats.*') ? 'is-active' : '' }}">
                    <i class="fas fa-chart-line" aria-hidden="true"></i>
                    <span>الإحصاءات</span>
                </a>
                <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}">
                    <i class="fas fa-boxes-stacked" aria-hidden="true"></i>
                    <span>المنتجات</span>
                </a>
                <a href="{{ route('admin.categories.create') }}" class="{{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                    <i class="fas fa-layer-group" aria-hidden="true"></i>
                    <span>الفئات</span>
                </a>
                <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}">
                    <i class="fas fa-receipt" aria-hidden="true"></i>
                    <span>الطلبات</span>
                </a>
                <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}">
                    <i class="fas fa-star" aria-hidden="true"></i>
                    <span>التقييمات</span>
                </a>
                <a href="{{ route('admin.coupons.index') }}" class="{{ request()->routeIs('admin.coupons.*') ? 'is-active' : '' }}">
                    <i class="fas fa-tags" aria-hidden="true"></i>
                    <span>الكوبونات</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                    <i class="fas fa-user-shield" aria-hidden="true"></i>
                    <span>الأعضاء</span>
                </a>
                <span class="admin-nav__label admin-nav__label--spaced">المتجر</span>
                <a href="{{ route('products.index') }}">
                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    <span>واجهة المتجر</span>
                </a>
            </nav>

            <div class="admin-side__foot">
                <span class="admin-side__avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <span class="admin-side__user">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->email }}</span>
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="icon-btn" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                        <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <nav class="breadcrumbs" aria-label="مسار التنقل">
                    <a href="{{ route('admin.products.index') }}">لوحة الإدارة</a>
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                    <span aria-current="page">@yield('breadcrumb', 'المنتجات')</span>
                </nav>
                <a href="{{ route('products.index') }}" class="btn btn--outline btn--sm">
                    <i class="fas fa-store" aria-hidden="true"></i> عرض المتجر
                </a>
            </header>

            <main id="main" class="admin-content">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
