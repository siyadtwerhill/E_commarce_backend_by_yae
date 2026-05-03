<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\ApiAuthController;
use App\Http\Controllers\API\UserController;   // ← fixed: was missing API\ namespace
use App\Http\Controllers\API\VendorController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ========================
// PUBLIC AUTH ROUTES
// ========================
Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);
Route::post('/verify-code', [ApiAuthController::class, 'verifyCode']);


// ========================
// AUTHENTICATED USER ROUTES
// ========================
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    });
});


// ========================
// ADMIN ROUTES
// ========================
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {

    Route::get('/users', [UserController::class, 'index']);
    Route::put('/users/{id}/make-vendor', [UserController::class, 'makeVendor']);

    Route::get('/vendors', [VendorController::class, 'index']);
    Route::put('/vendors/{id}/reject', [VendorController::class, 'reject']);
    Route::put('/vendors/{id}/suspend', [VendorController::class, 'suspend']);
    Route::put('/vendors/{id}/activate', [VendorController::class, 'activate']);
});


// ========================
// VENDOR ROUTES
// ========================
Route::middleware(['auth:sanctum', 'role:vendor'])->group(function () {

    Route::get('/vendor/me', [VendorController::class, 'me']);
    Route::put('/vendor/update', [VendorController::class, 'update']);
});