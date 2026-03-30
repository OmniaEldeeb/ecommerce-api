<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\NotificationController;

// ── Public routes ─────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register',       [AuthController::class, 'register']);
    Route::post('/login',          [AuthController::class, 'login']);
    Route::post('/forgot-password',[AuthController::class, 'forgotPassword']);
    Route::post('/verify-otp',     [AuthController::class, 'verifyOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// ── Public product routes ──────────────────────────────────────
Route::get('/categories',              [CategoryController::class, 'index']);
Route::get('/categories/{category}',   [CategoryController::class, 'show']);
Route::get('/products',                [ProductController::class, 'index']);
Route::get('/products/search',         [ProductController::class, 'search']);
Route::get('/products/{product}',      [ProductController::class, 'show']);

// ── Protected routes ───────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Auth ──────────────────────────────────────────────────
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);

    // ── Cart ──────────────────────────────────────────────────
    Route::get('/cart',                    [CartController::class, 'index']);
    Route::post('/cart',                   [CartController::class, 'add']);
    Route::put('/cart/{cartItem}',         [CartController::class, 'update']);
    Route::delete('/cart/{cartItem}',      [CartController::class, 'remove']);
    Route::delete('/cart',                 [CartController::class, 'clear']);

    // ── Wishlist ───────────────────────────────────────────────
    Route::get('/wishlist',                [WishlistController::class, 'index']);
    Route::post('/wishlist',               [WishlistController::class, 'toggle']);

    // ── Orders ────────────────────────────────────────────────
    Route::get('/orders',                  [OrderController::class, 'index']);
    Route::post('/orders',                 [OrderController::class, 'store']);
    Route::get('/orders/{order}',          [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel',  [OrderController::class, 'cancel']);

    // ── Payments ──────────────────────────────────────────────
    Route::post('/payments/{order}',       [PaymentController::class, 'pay']);
    Route::get('/payments/{order}',        [PaymentController::class, 'status']);

    // ── Coupons ───────────────────────────────────────────────
    Route::post('/coupons/apply',          [CouponController::class, 'apply']);

    // ── Reviews ───────────────────────────────────────────────
    Route::post('/reviews',                [ReviewController::class, 'store']);
    Route::put('/reviews/{review}',        [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}',     [ReviewController::class, 'destroy']);

    // ── Notifications ─────────────────────────────────────────
    Route::get('/notifications',           [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read',[NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // ── Admin routes ──────────────────────────────────────────
    Route::middleware('admin')->group(function () {
        // Categories
        Route::post('/categories',             [CategoryController::class, 'store']);
        Route::put('/categories/{category}',   [CategoryController::class, 'update']);
        Route::delete('/categories/{category}',[CategoryController::class, 'destroy']);

        // Products
        Route::post('/products',               [ProductController::class, 'store']);
        Route::put('/products/{product}',      [ProductController::class, 'update']);
        Route::delete('/products/{product}',   [ProductController::class, 'destroy']);

        // Coupons
        Route::get('/coupons',                 [CouponController::class, 'index']);
        Route::post('/coupons',                [CouponController::class, 'store']);
        Route::put('/coupons/{coupon}',        [CouponController::class, 'update']);
        Route::delete('/coupons/{coupon}',     [CouponController::class, 'destroy']);

        // Orders management
        Route::get('/admin/orders',            [OrderController::class, 'adminIndex']);
        Route::put('/admin/orders/{order}/status', [OrderController::class, 'updateStatus']);

        // Reviews management
        Route::get('/admin/reviews',           [ReviewController::class, 'index']);
        Route::put('/admin/reviews/{review}/approve', [ReviewController::class, 'approve']);
    });
});