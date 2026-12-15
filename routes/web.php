<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/brands', [BrandController::class, 'index'])->name('brands');
Route::post('/newsletter', [NewsletterController::class, 'store'])->name('newsletter.subscribe');

// Storefront login placeholder (Filament's admin login is filament.admin.auth.login, so no clash).
Route::get('/login', [PageController::class, 'comingSoon'])->name('login')->defaults('title', 'Login');

// Placeholder pages until each section is built.
$comingSoon = [
    'new-arrivals' => 'New Arrivals',
    'offers' => 'Offers',
    'about' => 'About',
    'contact' => 'Contact',
    'quote' => 'Request a Quote',
    'wishlist' => 'Wishlist',
    'cart' => 'Cart',
    'trade-accounts' => 'Trade Accounts',
];

foreach ($comingSoon as $slug => $title) {
    Route::get('/'.$slug, [PageController::class, 'comingSoon'])->name($slug)->defaults('title', $title);
}

