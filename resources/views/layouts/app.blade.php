<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('ui.brand'))</title>
    <meta name="description" content="{{ __('ui.footer.tagline') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="storefront-body">
    <a class="skip-link" href="#main">{{ __('ui.skip') }}</a>

    @php
        $cartCount = app(\App\Services\Cart::class)->count();
        $contact = app()->getLocale() === 'en' ? config('store.contact_en') : config('store.contact');
        $monogram = app()->getLocale() === 'en' ? 'S' : 'ص';
    @endphp

    <header class="site-header" id="siteHeader">
        <div class="store-bar">
            <div class="container store-bar__inner">
                <span class="store-bar__item">
                    <i class="fa-solid fa-gem" aria-hidden="true"></i>
                    {{ __('ui.store_bar', ['year' => date('Y')]) }}
                </span>
                <span class="store-bar__item store-bar__item--latin">{{ __('ui.store_bar_latin') }}</span>
            </div>
        </div>

        <div class="container site-header__inner">
            <a class="brand" href="{{ route('products.index') }}" aria-label="{{ __('ui.brand_home') }}">
                <span class="brand__mark" aria-hidden="true">{{ $monogram }}</span>
                <span class="brand__text">
                    <span class="brand__name">{{ __('ui.brand') }}</span>
                    <span class="brand__tag">{{ __('ui.brand_tag') }}</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="{{ __('ui.main_nav') }}">
                <a href="{{ route('products.index') }}#collection" class="{{ request()->routeIs('products.*') ? 'is-active' : '' }}">{{ __('ui.nav.collection') }}</a>
                <a href="{{ route('products.index') }}#categories">{{ __('ui.nav.categories') }}</a>
                <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'is-active' : '' }}">{{ __('ui.nav.orders') }}</a>
                <a href="{{ route('wishlist.index') }}" class="{{ request()->routeIs('wishlist.*') ? 'is-active' : '' }}">{{ __('ui.nav.wishlist') }}</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.*') ? 'is-active' : '' }}">{{ __('ui.nav.admin') }}</a>
                @endif
            </nav>

            <div class="site-actions">
                <a class="cart-link" href="{{ route('cart.index') }}" aria-label="{{ __('ui.cart_aria') }}">
                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                    <span class="cart-link__label">{{ __('ui.nav.cart') }}</span>
                    @if($cartCount > 0)
                        <span class="cart-link__count">{{ $cartCount }}</span>
                    @endif
                </a>

                <a class="icon-btn" href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                   title="{{ __('ui.language_label') }}" aria-label="{{ __('ui.language_label') }}">
                    <i class="fa-solid fa-language" aria-hidden="true"></i>
                </a>

                <span class="user-pill" title="{{ auth()->user()->email }}">
                    <span class="user-pill__avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                    @if(auth()->user()->isAdmin())
                        <span class="badge badge--gold">{{ __('ui.admin_badge') }}</span>
                    @endif
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="icon-btn" title="{{ __('ui.nav.logout') }}" aria-label="{{ __('ui.nav.logout') }}">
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
        <span class="site-footer__watermark" aria-hidden="true">{{ $monogram }}</span>
        <div class="container">
            <div class="site-footer__ornament" aria-hidden="true">
                <span></span>
                <i class="fa-solid fa-gem"></i>
                <span></span>
            </div>

            <div class="site-footer__grid">
                <div class="site-footer__brand">
                    <a class="brand" href="{{ route('products.index') }}">
                        <span class="brand__mark" aria-hidden="true">{{ $monogram }}</span>
                        <span class="brand__text">
                            <span class="brand__name">{{ __('ui.brand') }}</span>
                            <span class="brand__tag">{{ __('ui.brand_tag') }}</span>
                        </span>
                    </a>
                    <p>{{ __('ui.footer.tagline') }}</p>
                </div>

                <nav class="site-footer__nav" aria-label="{{ __('ui.footer_nav') }}">
                    <span class="eyebrow">{{ __('ui.footer.browse') }}</span>
                    <a href="{{ route('products.index') }}#collection">{{ __('ui.nav.collection') }}</a>
                    <a href="{{ route('products.index') }}#categories">{{ __('ui.nav.categories') }}</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.products.index') }}">{{ __('ui.nav.admin') }}</a>
                    @endif
                </nav>

                <nav class="site-footer__nav" aria-label="{{ __('ui.gallery_nav') }}">
                    <span class="eyebrow">{{ __('ui.footer.gallery') }}</span>
                    <a href="{{ route('pages.about') }}">{{ __('ui.footer.about') }}</a>
                    <a href="{{ route('pages.shipping') }}">{{ __('ui.footer.shipping') }}</a>
                    <a href="{{ route('pages.privacy') }}">{{ __('ui.footer.privacy') }}</a>
                    <a href="{{ route('pages.contact') }}">{{ __('ui.footer.contact') }}</a>
                </nav>

                <div class="site-footer__contact">
                    <span class="eyebrow">{{ __('ui.footer.reach') }}</span>

                    <ul class="footer-contact">
                        <li>
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            <span>{{ $contact['address'] }}</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                            <span class="ltr-value">{{ $contact['phone'] }}</span>
                        </li>
                        <li>
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span class="ltr-value">{{ $contact['whatsapp'] }}</span>
                        </li>
                        <li>
                            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                            <span class="ltr-value">{{ $contact['email'] }}</span>
                        </li>
                        <li>
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            <span>{{ $contact['hours'] }}</span>
                        </li>
                    </ul>

                    <div class="footer-social">
                        <span class="footer-social__item">
                            <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                            <span class="sr-only">{{ __('ui.footer.instagram') }}</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-snapchat" aria-hidden="true"></i>
                            <span class="sr-only">{{ __('ui.footer.snapchat') }}</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-tiktok" aria-hidden="true"></i>
                            <span class="sr-only">{{ __('ui.footer.tiktok') }}</span>
                        </span>
                        <span class="footer-social__item">
                            <i class="fa-brands fa-x-twitter" aria-hidden="true"></i>
                            <span class="sr-only">{{ __('ui.footer.x') }}</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="site-footer__bottom">
                <span>{{ __('ui.footer.rights', ['year' => date('Y')]) }}</span>
                <span class="site-footer__sign">{{ __('ui.footer.made') }} <i class="fa-solid fa-gem" aria-hidden="true"></i></span>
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
      onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        })();
    </script>

    @stack('scripts')
</body>
</html>
