<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\ApiAuthController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\VendorController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\CartController;
use App\Http\Controllers\API\CheckoutController;
use App\Http\Controllers\API\OrderController;

// ========================
// PUBLIC ROUTES
// ========================
Route::post('/register',    [ApiAuthController::class, 'register']);
Route::post('/login',       [ApiAuthController::class, 'login']);
Route::post('/verify-code', [ApiAuthController::class, 'verifyCode']);

// Public product & category browsing (storefront)
Route::get('/categories',         [CategoryController::class, 'index']);
Route::get('/products',           [ProductController::class, 'index']);
Route::get('/products/{id}',      [ProductController::class, 'show']);


// ========================
// AUTHENTICATED ROUTES
// ========================
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    });

    // Cart + checkout (customer-facing)
    Route::get('/cart',                   [CartController::class, 'index']);
    Route::post('/cart/add',              [CartController::class, 'add']);
    Route::put('/cart/items/{itemId}',    [CartController::class, 'updateItem']);
    Route::delete('/cart/items/{itemId}', [CartController::class, 'removeItem']);
    Route::delete('/cart/clear',          [CartController::class, 'clear']);
    Route::post('/checkout',              [CheckoutController::class, 'store']);
    Route::get('/orders',                 [OrderController::class, 'index']);
    Route::get('/orders/{id}',            [OrderController::class, 'show']);
});


// ========================
// ADMIN ROUTES
// ========================
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {

    // Users
    Route::get('/users',                    [UserController::class,     'index']);
    Route::put('/users/{id}/make-vendor',   [UserController::class,     'makeVendor']);

    // Vendors
    Route::get('/vendors',                  [VendorController::class,   'index']);
    Route::put('/vendors/{id}/reject',      [VendorController::class,   'reject']);
    Route::put('/vendors/{id}/suspend',     [VendorController::class,   'suspend']);
    Route::put('/vendors/{id}/activate',    [VendorController::class,   'activate']);

    // Categories (admin manages)
    Route::post('/categories',              [CategoryController::class, 'store']);
    Route::put('/categories/{id}',          [CategoryController::class, 'update']);
    Route::delete('/categories/{id}',       [CategoryController::class, 'destroy']);

    // Products (admin can manage all)
    Route::put('/products/{id}',            [ProductController::class,  'update']);
    Route::delete('/products/{id}',         [ProductController::class,  'destroy']);
    Route::post('/products/{id}/images',    [ProductController::class,  'uploadImages']);
    Route::put('/products/{id}/images',     [ProductController::class,  'updateImages']);
    Route::delete('/products/{id}/images/{imageId}', [ProductController::class, 'deleteImage']);
    Route::get('/admin/orders', [OrderController::class, 'adminIndex']);
    

});


// ========================
// VENDOR ROUTES
// ========================
Route::middleware(['auth:sanctum', 'role:vendor'])->group(function () {

    Route::get('/vendor/me',        [VendorController::class, 'me']);
    Route::get('/vendor/orders',    [VendorController::class, 'orders']);
    Route::put('/vendor/update',    [VendorController::class, 'update']);

    // Vendors manage their own products
    Route::post('/products',        [ProductController::class, 'store']);
    Route::put('/products/{id}',    [ProductController::class, 'update']);  // vendor edits own
    Route::delete('/products/{id}', [ProductController::class, 'destroy']); // vendor deletes own
    Route::post('/products/{id}/images',    [ProductController::class, 'uploadImages']);
    Route::put('/products/{id}/images',     [ProductController::class, 'updateImages']);
    Route::delete('/products/{id}/images/{imageId}', [ProductController::class, 'deleteImage']);
});