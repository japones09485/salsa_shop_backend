<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\SocialAuthController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\GenreController;
use App\Http\Controllers\Api\GeoController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\TrackController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VideoClipController;
use App\Http\Controllers\Api\WallController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:6,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum');
        Route::get('referrals', [AuthController::class, 'referrals'])->middleware('auth:sanctum');

        Route::get('{provider}/redirect', [SocialAuthController::class, 'redirect'])
            ->whereIn('provider', ['google', 'facebook']);
        Route::get('{provider}/callback', [SocialAuthController::class, 'callback'])
            ->whereIn('provider', ['google', 'facebook']);
    });

    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:6,1')
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware(['auth:sanctum', 'throttle:6,1']);

    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:6,1');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1');

    Route::prefix('stores')->group(function () {
        Route::get('/', [StoreController::class, 'index']);
        Route::get('mine', [StoreController::class, 'mine'])->middleware('auth:sanctum');
        Route::put('{store}', [StoreController::class, 'update'])->middleware('auth:sanctum');
        Route::post('{store}/avatar', [StoreController::class, 'uploadAvatar'])->middleware('auth:sanctum');
        Route::post('{store}/banner', [StoreController::class, 'uploadBanner'])->middleware('auth:sanctum');
        Route::post('{store}/background', [StoreController::class, 'uploadBackground'])->middleware('auth:sanctum');
        Route::put('{store}/wompi', [StoreController::class, 'updateWompiSettings'])->middleware('auth:sanctum');
        Route::get('{store}/collaborators', [StoreController::class, 'collaborators'])->middleware('auth:sanctum');
        Route::post('{store}/collaborators', [StoreController::class, 'addCollaborator'])->middleware('auth:sanctum');
        Route::delete('{store}/collaborators/{user}', [StoreController::class, 'removeCollaborator'])->middleware('auth:sanctum');
        Route::get('follows/mine', [FavoriteController::class, 'myStores'])->middleware('auth:sanctum');
        Route::post('{store}/follow', [FavoriteController::class, 'toggleStore'])->middleware('auth:sanctum');
        Route::get('{slug}', [StoreController::class, 'show']);
    });

    Route::prefix('tracks')->group(function () {
        Route::get('/', [TrackController::class, 'index']);
        Route::get('mine', [TrackController::class, 'mine'])->middleware('auth:sanctum');
        Route::post('/', [TrackController::class, 'store'])->middleware('auth:sanctum');
        Route::delete('{track}', [TrackController::class, 'destroy'])->middleware('auth:sanctum');
    });

    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('genres', [GenreController::class, 'index']);
    Route::get('search', [ProductController::class, 'index']);
    Route::get('home/featured', [ProductController::class, 'featured']);

    Route::prefix('geo')->group(function () {
        Route::get('countries', [GeoController::class, 'countries']);
        Route::get('countries/{country}/states', [GeoController::class, 'states']);
        Route::get('states/{state}/cities', [GeoController::class, 'cities']);
    });

    Route::prefix('products')->group(function () {
        Route::get('mine', [ProductController::class, 'mine'])->middleware('auth:sanctum');
        Route::post('/', [ProductController::class, 'store'])->middleware('auth:sanctum');
        Route::put('{product}', [ProductController::class, 'update'])->middleware('auth:sanctum');
        Route::patch('{product}/status', [ProductController::class, 'updateStatus'])->middleware('auth:sanctum');
        Route::delete('{product}', [ProductController::class, 'destroy'])->middleware('auth:sanctum');
        Route::post('{product}/images', [ProductController::class, 'storeImages'])->middleware('auth:sanctum');
        Route::post('{product}/images/{image}/replace', [ProductController::class, 'replaceImage'])->middleware('auth:sanctum');
        Route::patch('{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->middleware('auth:sanctum');
        Route::delete('{product}/images/{image}', [ProductController::class, 'destroyImage'])->middleware('auth:sanctum');
        Route::get('{product}/reviews', [ReviewController::class, 'index']);
        Route::get('{product}/reviews/mine', [ReviewController::class, 'mine'])->middleware('auth:sanctum');
        Route::post('{product}/reviews', [ReviewController::class, 'store'])->middleware('auth:sanctum');
        Route::get('favorites/mine', [FavoriteController::class, 'myProducts'])->middleware('auth:sanctum');
        Route::post('{product}/favorite', [FavoriteController::class, 'toggleProduct'])->middleware('auth:sanctum');
        Route::get('{product}', [ProductController::class, 'show']);
    });

    Route::prefix('users')->group(function () {
        Route::get('{user}/profile', [UserController::class, 'publicProfile']);
        Route::get('{user}/reviews', [UserController::class, 'publicReviews']);
    });

    Route::prefix('wall')->group(function () {
        Route::get('/', [WallController::class, 'index']);
        Route::post('/', [WallController::class, 'store'])->middleware(['auth:sanctum', 'throttle:20,1']);
        Route::delete('{post}', [WallController::class, 'destroy'])->middleware('auth:sanctum');
        Route::post('{post}/like', [WallController::class, 'toggleLike'])->middleware('auth:sanctum');
        Route::post('{post}/replies', [WallController::class, 'storeReply'])->middleware(['auth:sanctum', 'throttle:20,1']);
        Route::delete('replies/{reply}', [WallController::class, 'destroyReply'])->middleware('auth:sanctum');
    });

    Route::prefix('videos')->group(function () {
        Route::get('/', [VideoClipController::class, 'index']);
        Route::get('mine', [VideoClipController::class, 'mine'])->middleware('auth:sanctum');
        Route::post('/', [VideoClipController::class, 'store'])->middleware('auth:sanctum');
        Route::delete('{video}', [VideoClipController::class, 'destroy'])->middleware('auth:sanctum');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('cart', [CartController::class, 'show']);
        Route::post('cart/items', [CartController::class, 'addItem']);
        Route::patch('cart/items/{item}', [CartController::class, 'updateItem']);
        Route::delete('cart/items/{item}', [CartController::class, 'removeItem']);

        Route::get('addresses', [AddressController::class, 'index']);

        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);

        Route::post('payments/intents', [PaymentController::class, 'createIntent']);

        Route::get('conversations', [ConversationController::class, 'index']);
        Route::post('conversations', [ConversationController::class, 'store']);
        Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
        Route::post('conversations/{conversation}/messages', [ConversationController::class, 'sendMessage']);
    });

    Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('stores', [AdminController::class, 'createStore']);
        Route::get('stores/{store}/users', [AdminController::class, 'storeUsers']);
        Route::post('stores/{store}/users', [AdminController::class, 'createStoreUser']);
        Route::put('stores/{store}/users/{user}', [AdminController::class, 'updateStoreUser']);
        Route::delete('stores/{store}/users/{user}', [AdminController::class, 'removeStoreUser']);
        Route::get('sellers/pending', [AdminController::class, 'pendingSellers']);
        Route::patch('sellers/{store}/approve', [AdminController::class, 'approveSeller']);
        Route::get('sellers', [AdminController::class, 'sellers']);
        Route::patch('sellers/{store}/status', [AdminController::class, 'updateSellerStatus']);
        Route::patch('sellers/{store}/video-access', [AdminController::class, 'updateStoreVideoAccess']);
        Route::get('products/pending', [AdminController::class, 'pendingProducts']);
        Route::patch('products/{product}/moderate', [AdminController::class, 'moderateProduct']);
        Route::get('products', [AdminController::class, 'allProducts']);
        Route::post('products', [AdminController::class, 'createProduct']);
        Route::patch('products/{product}/status', [AdminController::class, 'updateProductStatus']);
        Route::get('summary', [AdminController::class, 'summary']);

        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

        Route::post('genres', [GenreController::class, 'store']);
        Route::put('genres/{genre}', [GenreController::class, 'update']);
        Route::delete('genres/{genre}', [GenreController::class, 'destroy']);

        Route::get('orders', [AdminController::class, 'orders']);
        Route::get('orders/{order}', [AdminController::class, 'orderShow']);

        Route::get('users', [AdminController::class, 'users']);
        Route::patch('users/{user}/status', [AdminController::class, 'updateUserStatus']);
        Route::post('users/{user}/impersonate', [AdminController::class, 'impersonate']);

        Route::get('tracks/archived', [AdminController::class, 'archivedTracks']);
        Route::post('tracks/{track}/restore', [AdminController::class, 'restoreTrack']);
    });

    Route::post('webhooks/wompi', [PaymentController::class, 'wompiWebhook']);
});
