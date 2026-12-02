<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * تسجيل الدخول، مع إنشاء حساب تلقائي للبريد غير المسجَّل.
     *
     * @throws ValidationException
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            $exists = User::where('email', $credentials['email'])->exists();

            if ($exists) {
                Log::warning('محاولة تسجيل دخول فاشلة', ['email' => $credentials['email']]);

                throw ValidationException::withMessages([
                    'email' => 'بيانات الدخول غير صحيحة.',
                ]);
            }

            $user = User::create([
                'name' => $request->string('name')->trim()->toString(),
                'email' => $credentials['email'],
                'password' => $credentials['password'],
                'is_admin' => false,
            ]);

            Auth::login($user, $remember);

            Log::info('تم إنشاء حساب جديد عبر صفحة الدخول', ['user_id' => $user->id]);
        }

        $request->session()->regenerate();

        $user = $request->user();

        return redirect()->intended(
            $user->isAdmin()
                ? route('admin.products.index')
                : route('products.index')
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'تم تسجيل الخروج بنجاح.');
    }
}
