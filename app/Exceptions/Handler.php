<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * أي أخطاء لا تريد تسجيلها هنا.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    public function register(): void
    {
        // تسجيل أخطاء الخادم الحقيقية فقط، دون تكرار أخطاء التحقق أو الصلاحيات.
        $this->reportable(function (Throwable $e) {
            if ($this->isExpectedException($e)) {
                return;
            }

            Log::error('خطأ غير متوقع في النظام', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'type' => get_class($e),
            ]);
        });

        // صفحة خطأ موحّدة لأخطاء الخادم فقط.
        $this->renderable(function (Throwable $e, Request $request) {
            if ($this->isExpectedException($e)) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'حدث خطأ غير متوقع. تم تسجيله في النظام.',
                ], 500);
            }

            return response()->view('errors.general', [], 500);
        });
    }

    /**
     * أخطاء متوقعة يجب أن تتعامل معها Laravel بطريقتها المعتادة.
     */
    private function isExpectedException(Throwable $e): bool
    {
        return $e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof ModelNotFoundException
            || $e instanceof HttpExceptionInterface;
    }
}
