<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * All editable homepage copy and imagery. Values saved from the Filament "Homepage" page
 * (site_settings rows, one per section) override the defaults, which mirror the Figma frame 1:2.
 * Testimonial cards come from the testimonials table.
 */
class HomepageContent
{
    public const CACHE_KEY = 'homepage_content';

    /** Sections stored in site_settings, in admin order. */
    public const SECTIONS = ['topbar', 'header', 'nav', 'hero', 'features', 'featured', 'brands', 'supply', 'bestseller', 'ordering', 'testimonials', 'newsletter', 'footer'];

    public static function get(): array
    {
        try {
            return Cache::rememberForever(static::CACHE_KEY, fn () => static::build());
        } catch (Throwable $e) {
            report($e);

            return static::defaults();
        }
    }

    public static function flush(): void
    {
        Cache::forget(static::CACHE_KEY);
    }

    /** Defaults overlaid with the saved settings (each saved section replaces its default keys). */
    public static function build(): array
    {
        $content = static::defaults();

        foreach (SiteSetting::whereIn('key', static::SECTIONS)->get() as $row) {
            $value = $row->value;
            if (! is_array($value)) {
                continue;
            }
            $content[$row->key] = array_is_list($content[$row->key]) ? $value : array_replace($content[$row->key], $value);
        }

        $items = Testimonial::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        if ($items->isNotEmpty() || SiteSetting::where('key', 'testimonials')->exists()) {
            $content['testimonials']['items'] = $items->map(fn (Testimonial $t) => [
                'name' => $t->name,
                'role' => $t->role,
                'avatar' => $t->avatar,
                'quote' => $t->quote,
                'stars' => $t->stars,
                'highlight' => $t->highlight,
            ])->all();
        }

        return $content;
    }

    /** Resolve an image path: bundled files live in public/images, uploads on the public disk. */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/'.$path);
    }

    public static function defaults(): array
    {
        return [
            'topbar' => [
                'phone' => '+971 4 2733291',
                'email' => 'sales@babji.com',
                'social' => [
                    ['name' => 'Facebook', 'icon' => 'images/social/facebook.svg', 'url' => 'https://www.facebook.com/BabjiLLC/'],
                    ['name' => 'Instagram', 'icon' => 'images/social/instagram.svg', 'url' => 'https://www.instagram.com/babjitradingllc/'],
                    ['name' => 'Pinterest', 'icon' => 'images/social/pinterest.svg', 'url' => '#'],
                    ['name' => 'YouTube', 'icon' => 'images/social/youtube.svg', 'url' => 'https://www.youtube.com/@babjitradingllc/'],
                    ['name' => 'LinkedIn', 'icon' => 'images/social/linkedin.svg', 'url' => 'https://www.linkedin.com/company/babji-trading-est-/'],
                ],
            ],
            'header' => [
                'logo' => 'images/logo.png',
                'search_placeholder' => 'Search by product name or SKU',
                'quote_text' => 'Request a Quote',
                'quote_url' => '/quote',
            ],
            'nav' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Products', 'url' => '/products'],
                ['label' => 'Brands', 'url' => '/brands'],
                ['label' => 'New Arrivals', 'url' => '/new-arrivals'],
                ['label' => 'Offers', 'url' => '/offers'],
                ['label' => 'About', 'url' => '/about'],
                ['label' => 'Contact', 'url' => '/contact'],
            ],
            'hero' => [
                'title' => 'Holesaws Cutting & Grinding Wheels',
                'subtitle' => 'All types of Holesaws, Cutting Saws & Grinding Wheels',
                'image' => 'images/hero.jpg',
                'button_text' => 'Shop Now',
                'button_url' => '/products?q=holesaw',
            ],
            'features' => [
                ['icon' => 'images/icons/feature-dubai-base.png', 'title' => 'Dubai Base', 'caption' => 'Ras Al Khor Industrial Area', 'bold' => false],
                ['icon' => 'images/icons/feature-warehousing.png', 'title' => 'Trade Warehousing', 'caption' => 'Import and storage', 'bold' => true],
                ['icon' => 'images/icons/feature-uae-supply.png', 'title' => 'UAE Supply', 'caption' => 'Local distribution', 'bold' => true],
                ['icon' => 'images/icons/feature-export.png', 'title' => 'Export Supply', 'caption' => 'Worldwide buyers', 'bold' => true],
            ],
            'featured' => [
                'eyebrow' => 'Selected products',
                'heading' => 'Featured products',
                'subtitle' => 'Product examples below are placeholders. Ask for current availability and trade pricing.',
            ],
            'brands' => [
                'eyebrow' => 'Partner brands',
                'heading' => 'Brands for professional buyers',
            ],
            'supply' => [
                'eyebrow' => 'Built for trade',
                'heading' => 'A dependable supply partner for your workshop',
                'text' => 'From sourcing and storage to local distribution and export, Babji supplies hardware for professional buyers.',
                'image' => 'images/shopfront.jpg',
                'tiles' => array_fill(0, 4, ['icon' => 'images/icons/feature-dubai-base.png', 'title' => 'Import and warehousing', 'caption' => 'A broad hardware catalogue supported from Dubai.']),
            ],
            'bestseller' => [
                'eyebrow' => 'Selected products',
                'heading' => 'Best Seller',
                'subtitle' => 'Product examples below are placeholders. Ask for current availability and trade pricing.',
            ],
            'ordering' => [
                'eyebrow' => 'Ordering',
                'heading' => 'How ordering works',
                'steps' => [
                    ['title' => 'Browse', 'caption' => 'Find a product by name, category or SKU.'],
                    ['title' => 'Build a quote', 'caption' => 'Add products and quantities to your request.'],
                    ['title' => 'Confirm pricing', 'caption' => 'Receive pricing and availability from the team.'],
                    ['title' => 'Arrange supply', 'caption' => 'Choose delivery or collection.'],
                ],
            ],
            'testimonials' => [
                'eyebrow' => 'Trade relationships',
                'heading' => 'Testimonials',
                'items' => [
                    ['name' => 'Olivia Carter', 'role' => 'CEO', 'avatar' => 'images/avatars/olivia-carter.png', 'quote' => "Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since 1966.", 'stars' => 5, 'highlight' => false],
                    ['name' => 'Ethan Miller', 'role' => 'Product Designer', 'avatar' => 'images/avatars/ethan-miller.png', 'quote' => 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.', 'stars' => 5, 'highlight' => true],
                    ['name' => 'Ahmed Ali', 'role' => 'constriction head', 'avatar' => 'images/avatars/ahmed-ali.png', 'quote' => "Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since 1966.", 'stars' => 5, 'highlight' => false],
                ],
            ],
            'newsletter' => [
                'eyebrow' => 'Weekly Newsletter',
                'heading' => 'Get new stock, offers and price updates every week.',
                'placeholder' => 'work email address',
                'button_text' => 'Subscribe',
                'success' => 'Thanks! You will get our weekly stock, offers and price updates.',
            ],
            'footer' => [
                'logo' => 'images/logo-footer-mask.png',
                'blurb' => 'Furniture fittings and woodworking hardware for trade buyers in the UAE and export markets.',
                'columns' => [
                    ['title' => 'Company', 'links' => [
                        ['label' => 'About Babji', 'url' => '/about'],
                        ['label' => 'Brands', 'url' => '/brands'],
                        ['label' => 'Trade Account', 'url' => '/trade-accounts'],
                    ]],
                    ['title' => 'Products', 'links' => [
                        ['label' => 'Hinges and slides', 'url' => '/products?q=hinge'],
                        ['label' => 'Fasteners and fixings', 'url' => '/products?q=screw'],
                        ['label' => 'Edge banding and seals', 'url' => '/products?q=edge'],
                        ['label' => 'Cutting and drilling', 'url' => '/products?q=drill'],
                        ['label' => 'View all categories', 'url' => '/products'],
                    ]],
                ],
                'contact_title' => 'Contact',
                'address' => 'P.O.Box 27757, 18th Street, Ras al Khor Industrial Area 2, Al Aweer, Dubai, UAE.',
                'email' => 'sales@babji.com',
                'phone' => '+971 4 2733291',
                'copyright' => '© babji 2026 - All rights reserved Site by: Bohradevelopers',
            ],
        ];
    }
}
