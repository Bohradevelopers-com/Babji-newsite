<?php

namespace App\Providers;

use App\Http\Responses\Filament\LoginResponse as FilamentLoginResponse;
use App\Http\Responses\Filament\LogoutResponse as FilamentLogoutResponse;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Testimonial;
use App\Observers\MediaUploadObserver;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as FilamentLoginResponseContract;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as FilamentLogoutResponseContract;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FilamentLoginResponseContract::class, FilamentLoginResponse::class);
        $this->app->singleton(FilamentLogoutResponseContract::class, FilamentLogoutResponse::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        RateLimiter::for('customer-login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(10)->by($request->ip()),
            ];
        });

        Product::observe(new MediaUploadObserver(['image', 'gallery']));
        Brand::observe(new MediaUploadObserver(['logo']));
        Category::observe(new MediaUploadObserver(['image']));
        Testimonial::observe(new MediaUploadObserver(['avatar']));
        Page::observe(new MediaUploadObserver(['hero_image']));

        // Font Awesome on the Filament "Homepage content" page only, for the icon previews.
        FilamentView::registerRenderHook(
            PanelsRenderHook::STYLES_AFTER,
            fn (): string => request()->routeIs('filament.admin.pages.homepage')
                ? Blade::render("@vite('resources/css/fontawesome.css')")
                : '',
        );
    }
}
