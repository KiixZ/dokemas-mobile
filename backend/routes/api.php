<?php

use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DestinationController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\ItineraryController;
use App\Http\Controllers\Api\DestinationRefController;
use App\Http\Controllers\Api\PreferenceController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes (guest)
|--------------------------------------------------------------------------
*/
Route::get('register', function () {
    return response()->json(['message' => 'Method GET not allowed. Use POST to register.'], 405);
});
Route::post('register', [AuthController::class, 'register']);
Route::get('login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');
Route::post('login', [AuthController::class, 'login']);

// Verifikasi email setelah registrasi
Route::post('email/verify', [AuthController::class, 'verifyEmail']);
Route::post('email/resend', [AuthController::class, 'resendVerification']);

// Password Reset Routes
Route::post('forgot-password', [\App\Http\Controllers\Api\PasswordResetController::class, 'forgotPassword']);
Route::post('verify-otp', [\App\Http\Controllers\Api\PasswordResetController::class, 'verifyOtp']);
Route::post('reset-password', [\App\Http\Controllers\Api\PasswordResetController::class, 'resetPassword']);

Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{category}', [CategoryController::class, 'show']);
Route::get('facilities', [FacilityController::class, 'index']);
Route::get('destinations', [DestinationController::class, 'index']);
Route::get('destinations/{destination}', [DestinationController::class, 'show']);
Route::get('destinations/{destination}/reviews', [ReviewController::class, 'indexByDestination']);
Route::prefix('catalog')->group(function () {
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('sub-categories', [CatalogController::class, 'subCategories']);
    Route::get('banners', [CatalogController::class, 'banners']);
    Route::get('destinations', [CatalogController::class, 'destinations']);
    Route::get('nearby', [CatalogController::class, 'nearby']);
    Route::get('destinations/{upstreamId}', [CatalogController::class, 'detail']);
});
// Ulasan publik destinasi katalog Pemkab (lewat penunjuk destination_refs)
Route::get('destination-refs/upstream/{upstreamId}/reviews', [ReviewController::class, 'indexByUpstream']);
Route::get('destination-refs/{ref}/reviews', [ReviewController::class, 'indexByRef']);

/*
|--------------------------------------------------------------------------
| Authenticated routes (user)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Account
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('profile', [AuthController::class, 'updateProfile']);
    // upload avatar (multipart -> pakai POST; field: avatar)
    Route::post('profile/avatar', [AuthController::class, 'updateProfile']);

    // Penunjuk destinasi katalog Pemkab -> relasi lokal (review/wishlist/itinerary)
    Route::post('destination-refs', [DestinationRefController::class, 'store']);
    Route::get('destination-refs/{upstreamId}', [DestinationRefController::class, 'show']);
    Route::post('destination-refs/bulk', [DestinationRefController::class, 'bulk']);

    // Preferensi wisata (onboarding ala Spotify)
    Route::get('me/preferences', [PreferenceController::class, 'index']);
    Route::put('me/preferences', [PreferenceController::class, 'update']);
    Route::delete('me/preferences', [PreferenceController::class, 'destroy']);

    // Reviews
    Route::get('me/reviews', [ReviewController::class, 'myReviews']);
    Route::post('destinations/{destination}/reviews', [ReviewController::class, 'store']);
    // Ulasan destinasi katalog Pemkab
    Route::post('destination-refs/{ref}/reviews', [ReviewController::class, 'storeByRef']);
    Route::put('reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy']);

    // Wishlist
    Route::get('wishlist', [WishlistController::class, 'index']);
    Route::post('wishlist', [WishlistController::class, 'store']);
    Route::post('wishlist/toggle', [WishlistController::class, 'toggle']);
    Route::delete('wishlist/ref/{ref}', [WishlistController::class, 'destroyByRef']);
    Route::delete('wishlist/{destination}', [WishlistController::class, 'destroy']);

    // Itineraries
    Route::apiResource('itineraries', ItineraryController::class);
    Route::post('itineraries/{itinerary}/items', [ItineraryController::class, 'addItem']);
    Route::patch('itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'updateItem']);
    Route::delete('itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'removeItem']);

    /*
    |----------------------------------------------------------------------
    | Admin routes
    |----------------------------------------------------------------------
    */
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', function () {
            return response()->json(['message' => 'DOKEMAS Admin API Base Route']);
        });
        Route::get('dashboard', DashboardController::class);

        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('facilities', FacilityController::class)->except(['index']);
        Route::apiResource('destinations', DestinationController::class)->except(['index', 'show']);
        Route::apiResource('users', AdminUserController::class);
        Route::get('reviews', [\App\Http\Controllers\Api\Admin\ReviewController::class, 'index']);
        Route::patch('reviews/{review}/status', [\App\Http\Controllers\Api\Admin\ReviewController::class, 'updateStatus']);
        Route::delete('reviews/{review}', [\App\Http\Controllers\Api\Admin\ReviewController::class, 'destroy']);


        // Galeri foto destinasi (upload auto-convert ke WebP)
        Route::post('destinations/{destination}/images', [DestinationController::class, 'uploadImages']);
        Route::delete('destination-images/{image}', [DestinationController::class, 'deleteImage']);
    });
});