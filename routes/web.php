<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerEmailVerificationController;
use App\Http\Controllers\CustomerPasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/new-arrivals', [ProductController::class, 'newArrivals'])->name('new-arrivals');
Route::get('/offers', [ProductController::class, 'offers'])->name('offers');
Route::get('/stock-clearance', [ProductController::class, 'stockClearance'])->name('stock-clearance');

Route::get('/brands', [BrandController::class, 'index'])->name('brands');

Route::post('/newsletter', [NewsletterController::class, 'store'])->name('newsletter.subscribe');
Route::get('/catalogue', [PageController::class, 'catalogue'])->name('catalogue');
Route::post('/catalogue-request', [PageController::class, 'submitCatalogue'])->name('catalogue.request');

Route::middleware('guest:customer')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->middleware('throttle:customer-login')
        ->name('login.store');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/forgot-password', [CustomerPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [CustomerPasswordController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [CustomerPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [CustomerPasswordController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth:customer')
    ->name('logout');

Route::middleware('auth:customer')->group(function () {
    Route::get('/email/verify', [CustomerEmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [CustomerEmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [CustomerEmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware('auth:customer')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [CustomerAccountController::class, 'show'])->name('show');
    Route::get('/edit', [CustomerAccountController::class, 'edit'])->name('edit');
    Route::put('/edit', [CustomerAccountController::class, 'update'])->name('update');
    Route::get('/wishlist', [CustomerAccountController::class, 'wishlist'])->name('wishlist');
    Route::get('/purchases', [CustomerAccountController::class, 'purchases'])->name('purchases');
});

Route::get('/wishlist', [PageController::class, 'wishlist'])->name('wishlist');
Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::put('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::redirect('/compare', '/products', 302)->name('compare');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'submitContact'])->name('contact.submit');
Route::get('/quote', [PageController::class, 'quote'])->name('quote');
Route::post('/quote', [PageController::class, 'submitQuote'])->name('quote.submit');
Route::get('/trade-accounts', [PageController::class, 'tradeAccounts'])->name('trade-accounts');
Route::post('/trade-accounts', [PageController::class, 'submitTrade'])->name('trade.submit');

// CMS pages (career, terms, privacy, return-policy, plus any custom slugs).
Route::get('/page/{slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/career', fn () => app(PageController::class)->show('career'))->name('career');
Route::get('/terms', fn () => app(PageController::class)->show('terms'))->name('terms');
Route::get('/privacy', fn () => app(PageController::class)->show('privacy'))->name('privacy');
Route::get('/return-policy', fn () => app(PageController::class)->show('return-policy'))->name('return-policy');

// Legacy babji.com URL aliases (301) so nothing is left behind for bookmarks / SEO.
Route::redirect('/about-us', '/about', 301);
Route::redirect('/contact-us', '/contact', 301);
Route::redirect('/our-products', '/products', 301);
Route::redirect('/new-stock-arrivals', '/new-arrivals', 301);
Route::redirect('/special-offers', '/offers', 301);
Route::redirect('/privacy-policy', '/privacy', 301);
Route::redirect('/terms-condition', '/terms', 301);
Route::redirect('/catalagoue', '/catalogue', 301);
Route::redirect('/user/wishlist', '/wishlist', 301);
Route::redirect('/user/check-out', '/checkout', 301);
Route::get('/product/{slug}', fn (string $slug) => redirect()->route('products.show', ['slug' => $slug], 301));
