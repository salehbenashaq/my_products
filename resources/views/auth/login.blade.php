@extends('layouts.auth')

@section('title', 'تسجيل الدخول — معرض صالح وبابقي')

@section('content')
    <div class="auth-card">
        <header class="auth-card__head">
            <span class="eyebrow">مرحباً بعودتك</span>
            <h1 class="auth-title">تسجيل الدخول</h1>
            <p class="auth-sub">أدخل بياناتك للوصول إلى مجموعة المنتجات ولوحة الإدارة.</p>
        </header>

        <form method="POST" action="{{ route('login.post') }}" novalidate>
            @csrf

            <div class="field">
                <label for="name">الاسم الكامل</label>
                <div class="field-control">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <input id="name" type="text" name="name" class="input @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" placeholder="مثال: صالح الحارثي"
                           autocomplete="name" required>
                </div>
                @error('name')<span class="field__error">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="email">البريد الإلكتروني</label>
                <div class="field-control">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <input id="email" type="email" name="email" class="input @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="you@example.com"
                           autocomplete="email" dir="ltr" required>
                </div>
                @error('email')<span class="field__error">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="password">كلمة المرور</label>
                <div class="field-control">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <input id="password" type="password" name="password" class="input @error('password') is-invalid @enderror"
                           placeholder="8 أحرف على الأقل" autocomplete="current-password" required>
                </div>
                @error('password')<span class="field__error">{{ $message }}</span>@enderror
            </div>

            <label class="check">
                <input type="checkbox" name="remember" value="1">
                إبقاء الجلسة مفتوحة
            </label>

            <button type="submit" class="btn btn--gold btn--block">
                دخول إلى المعرض
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-note">
            <i class="fas fa-circle-info" aria-hidden="true"></i>
            <span>إن لم يكن لديك حساب، سيُنشأ حساب جديد تلقائياً بنفس البيانات. كلمة المرور يجب أن تكون 8 أحرف على الأقل.</span>
        </p>
    </div>
@endsection
