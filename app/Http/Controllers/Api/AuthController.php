<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * إصدار توكن Sanctum للعميل بعد التحقق من البريد وكلمة المرور.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email'))->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة.',
            ]);
        }

        $device = $request->string('device_name')->trim()->toString();

        // الصلاحيات تُحدَّد في الخادم من دور المستخدم، ولا يستطيع العميل طلب صلاحية إدارة.
        $abilities = $user->isAdmin() ? ['buyer', 'admin'] : ['buyer'];

        $token = $user->createToken($device !== '' ? $device : 'api-token', $abilities)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'user' => new UserResource($user),
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * إبطال التوكن المستخدم في الطلب الحالي فقط.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        $token?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج وإبطال التوكن.']);
    }
}
