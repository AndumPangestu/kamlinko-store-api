<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Password;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ProductTagController;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\Auth\EmailVerificationController;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);


// //password reset
Route::post('/auth/forgot-password', [PasswordController::class, 'sendResetLinkEmail']);
Route::get('/auth/reset-password/{token}', [PasswordController::class, 'getToken'])->name('password.reset');
Route::post('/auth/reset-password', [PasswordController::class, 'resetPassword']);

// Route::get('/auth/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed'])->name('verification.verify');
Route::get('/auth/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->name('verification.verify');

Route::post('/auth/email/verification-notification', [EmailVerificationController::class, 'resendVerificationEmail'])->middleware(['throttle:6,1']);

route::middleware(['auth:sanctum', EnsureEmailIsVerified::class])->group(function () {

    //users
    Route::get('/users/current', [UserController::class, 'retrieve']);
    Route::patch('/users/current', [UserController::class, 'update']);
    Route::put('/users/current/address', [UserController::class, 'addressUpdate']);


    //carts
    Route::get('/carts', [CartController::class, 'retrieve']);
    Route::post('/carts', [CartController::class, 'create']);
    Route::patch('/carts/{id}', [CartController::class, 'update']);
    Route::delete('/carts/{id}', [CartController::class, 'delete']);


    //transactions initiate
    Route::post('/transactions/initiate', [TransactionController::class, 'initiate']);
    Route::get('/transactions/initiate', [TransactionController::class, 'getInitiate']);


    //transactions
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'create']);
    Route::patch('/transactions/{id}/cancel', [TransactionController::class, 'cancel']);
    Route::post('/transactions/{id}/pay', [TransactionController::class, 'pay']);
    Route::patch('/transactions/{id}/complete', [TransactionController::class, 'complete']);
    Route::get('/transactions/{id}', [TransactionController::class, 'get']);


    //vouchers
    Route::post('/vouchers/redeem', [VoucherController::class, 'redeemVoucher']);

    //wishlists
    Route::get('/wishlists', [WishlistController::class, 'index']);
    Route::post('/wishlists', [WishlistController::class, 'create']);
    Route::delete('/wishlists/{id}', [WishlistController::class, 'delete']);


    //shippings
    Route::get('/shipping-costs', [ShippingController::class, 'calculateShippingCost']);

    //auth
    Route::post('/auth/change-password', [PasswordController::class, 'changePassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});



Route::get('/addresses/provinces', [AddressController::class, 'getProvinces']);
Route::get('/addresses/cities', [AddressController::class, 'getCities']);
Route::get('/addresses/subdistricts', [AddressController::class, 'getSubdistricts']);


//products
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'retrieve']);


//product-categories
Route::get('/product-categories', [ProductCategoryController::class, 'index']);
Route::get('/product-categories/highlighted', [ProductCategoryController::class, 'retrieveHighlighted']);


//product-tags
Route::get('/product-tags', [ProductTagController::class, 'index']);

//brands
Route::get('/brands', [BrandController::class, 'index']);


//vouchers
Route::get('/vouchers', [VoucherController::class, 'index']);
Route::get('/vouchers/{slug}', [VoucherController::class, 'get']);





//banners
Route::get('/banners', [BannerController::class, 'index']);


//faqs
Route::get('/faqs', [FaqController::class, 'index']);
