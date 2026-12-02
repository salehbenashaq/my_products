<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderByDesc('is_admin')->orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /**
     * تبديل صلاحية المستخدم بين مدير ومستخدم عادي.
     */
    public function toggleRole(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'لا يمكنك تغيير صلاحية حسابك الحالي.');
        }

        $user->update(['is_admin' => ! $user->isAdmin()]);

        Log::info('تم تحديث صلاحية المستخدم', [
            'user_id' => $user->id,
            'is_admin' => $user->isAdmin(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم تحديث صلاحية «'.$user->name.'» بنجاح.');
    }
}
