<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يفرض استجابات JSON على مسارات API حتى لو أرسل العميل طلبًا
 * بدون ترويسة Accept، فتُرجع الأخطاء 401/422 بدل تحويل 302.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
