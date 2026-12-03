<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes  (REST + Sanctum)
|--------------------------------------------------------------------------
| تُصدِر POST /api/login توكن Sanctum، وتُحمى بقية المسارات بوسيط
| auth:sanctum. واجهة الموقع (web.php) تعمل كما هي دون أي تغيير.
*/

// عام — بدون توكن
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

Route::get('/products', [ProductController::class, 'index'])->name('api.products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('api.products.show');
Route::get('/categories', [CategoryController::class, 'index'])->name('api.categories.index');

// محمي — يتطلب Authorization: Bearer <token>
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::get('/user', [AuthController::class, 'me'])->name('api.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/cart', [CartController::class, 'index'])->name('api.cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.store');
    Route::patch('/cart/items/{product}', [CartController::class, 'update'])->name('api.cart.update');
    Route::delete('/cart/items/{product}', [CartController::class, 'destroy'])->name('api.cart.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('api.cart.clear');

    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('api.orders.show');
});
