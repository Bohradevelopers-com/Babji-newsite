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
    public const SECTIONS = ['topbar', 'header', 'nav', 'hero', 'features', 'featured', 'brands', 'supply', 'bestseller', 'ordering', 'testimonials', 'newsletter', 'footer', 'catalogue', 'brands_page'];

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

    /**
     * Slides for the hero slider. Empty slides fall back to the single hero content,
     * and blank slide fields fall back to the matching single-hero value.
     */
    public static function heroSlides(array $hero): array
    {
        $base = [
            'image' => $hero['image'] ?? null,
            'eyebrow' => '',
            'title' => $hero['title'] ?? '',
            'subtitle' => $hero['subtitle'] ?? '',
            'button_text' => $hero['button_text'] ?? '',
            'button_url' => $hero['button_url'] ?? '/',
        ];
        $slides = array_values(array_filter($hero['slides'] ?? [], 'is_array'));
        if ($slides === []) {
            return [$base];
        }

        return array_map(function (array $slide) use ($base) {
            $out = [];
            foreach ($base as $key => $default) {
                $value = $slide[$key] ?? null;
                if (is_array($value)) {
                    $value = reset($value) ?: null;
                }
                $out[$key] = ($value === null || $value === '') && $key !== 'eyebrow' && $key !== 'subtitle' ? $default : ($value ?? $default);
            }

            return $out;
        }, $slides);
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

    /**
     * Sanitise an admin-entered Font Awesome class list (e.g. "fa-solid fa-truck").
     * Returns the fallback when the value is empty, an old image path, or contains anything else.
     */
    public static function iconClass(?string $icon, string $fallback = ''): string
    {
        $icon = strtolower(trim(preg_replace('/\s+/', ' ', (string) $icon)));
        if ($icon === '' || ! preg_match('/^[a-z0-9 -]+$/', $icon)) {
            return $fallback;
        }
        $tokens = explode(' ', $icon);
        $hasName = false;
        foreach ($tokens as $token) {
            if (! str_starts_with($token, 'fa-')) {
                return $fallback;
            }
            if (! in_array($token, ['fa-solid', 'fa-regular', 'fa-brands', 'fa-classic'], true)) {
                $hasName = true;
            }
        }

        return $hasName ? $icon : $fallback;
    }

    /**
     * Storefront display class for an admin-chosen icon: solid icons are shown in the
     * outline (regular) style when the free set has one, so they match the thin line
     * icons of the design. The stored admin value is not changed.
     */
    public static function outlineIconClass(string $classes): string
    {
        $tokens = explode(' ', $classes);
        if (! in_array('fa-solid', $tokens, true) && ! in_array('fas', $tokens, true)) {
            return $classes;
        }
        $regular = [
        'address-book', 'address-card', 'alarm-clock', 'angry', 'arrow-alt-circle-down', 'arrow-alt-circle-left', 'arrow-alt-circle-right', 'arrow-alt-circle-up',
        'bar-chart', 'bell', 'bell-slash', 'bookmark', 'building', 'calendar', 'calendar-alt', 'calendar-check',
        'calendar-days', 'calendar-minus', 'calendar-plus', 'calendar-times', 'calendar-xmark', 'camera', 'camera-alt', 'caret-square-down',
        'caret-square-left', 'caret-square-right', 'caret-square-up', 'chart-bar', 'check-circle', 'check-square', 'chess-bishop', 'chess-king',
        'chess-knight', 'chess-pawn', 'chess-queen', 'chess-rook', 'circle', 'circle-check', 'circle-dot', 'circle-down',
        'circle-left', 'circle-pause', 'circle-play', 'circle-question', 'circle-right', 'circle-stop', 'circle-up', 'circle-user',
        'circle-xmark', 'clipboard', 'clock', 'clock-four', 'clone', 'closed-captioning', 'cloud', 'comment',
        'comment-alt', 'comment-dots', 'commenting', 'comments', 'compass', 'contact-book', 'contact-card', 'copy',
        'copyright', 'credit-card', 'credit-card-alt', 'dizzy', 'dot-circle', 'drivers-license', 'edit', 'envelope',
        'envelope-open', 'eye', 'eye-slash', 'face-angry', 'face-dizzy', 'face-flushed', 'face-frown', 'face-frown-open',
        'face-grimace', 'face-grin', 'face-grin-beam', 'face-grin-beam-sweat', 'face-grin-hearts', 'face-grin-squint', 'face-grin-squint-tears', 'face-grin-stars',
        'face-grin-tears', 'face-grin-tongue', 'face-grin-tongue-squint', 'face-grin-tongue-wink', 'face-grin-wide', 'face-grin-wink', 'face-kiss', 'face-kiss-beam',
        'face-kiss-wink-heart', 'face-laugh', 'face-laugh-beam', 'face-laugh-squint', 'face-laugh-wink', 'face-meh', 'face-meh-blank', 'face-rolling-eyes',
        'face-sad-cry', 'face-sad-tear', 'face-smile', 'face-smile-beam', 'face-smile-wink', 'face-surprise', 'face-tired', 'file',
        'file-alt', 'file-archive', 'file-audio', 'file-clipboard', 'file-code', 'file-excel', 'file-image', 'file-lines',
        'file-pdf', 'file-powerpoint', 'file-text', 'file-video', 'file-word', 'file-zipper', 'flag', 'floppy-disk',
        'flushed', 'folder', 'folder-blank', 'folder-closed', 'folder-open', 'font-awesome', 'font-awesome-flag', 'font-awesome-logo-full',
        'frown', 'frown-open', 'futbol', 'futbol-ball', 'gem', 'grimace', 'grin', 'grin-alt',
        'grin-beam', 'grin-beam-sweat', 'grin-hearts', 'grin-squint', 'grin-squint-tears', 'grin-stars', 'grin-tears', 'grin-tongue',
        'grin-tongue-squint', 'grin-tongue-wink', 'grin-wink', 'hand', 'hand-back-fist', 'hand-lizard', 'hand-paper', 'hand-peace',
        'hand-point-down', 'hand-pointer', 'hand-point-left', 'hand-point-right', 'hand-point-up', 'hand-rock', 'hand-scissors', 'handshake',
        'handshake-alt', 'handshake-simple', 'hand-spock', 'hard-drive', 'hdd', 'headphones', 'headphones-alt', 'headphones-simple',
        'heart', 'home', 'home-alt', 'home-lg-alt', 'hospital', 'hospital-alt', 'hospital-wide', 'hourglass',
        'hourglass-2', 'hourglass-empty', 'hourglass-half', 'house', 'id-badge', 'id-card', 'image', 'images',
        'keyboard', 'kiss', 'kiss-beam', 'kiss-wink-heart', 'laugh', 'laugh-beam', 'laugh-squint', 'laugh-wink',
        'lemon', 'life-ring', 'lightbulb', 'list-alt', 'map', 'meh', 'meh-blank', 'meh-rolling-eyes',
        'message', 'minus-square', 'money-bill-1', 'money-bill-alt', 'moon', 'newspaper', 'note-sticky', 'object-group',
        'object-ungroup', 'paper-plane', 'paste', 'pause-circle', 'pen-to-square', 'play-circle', 'plus-square', 'question-circle',
        'rectangle-list', 'rectangle-times', 'rectangle-xmark', 'registered', 'sad-cry', 'sad-tear', 'save', 'share-from-square',
        'share-square', 'smile', 'smile-beam', 'smile-wink', 'snowflake', 'soccer-ball', 'square', 'square-caret-down',
        'square-caret-left', 'square-caret-right', 'square-caret-up', 'square-check', 'square-full', 'square-minus', 'square-plus', 'star',
        'star-half', 'star-half-alt', 'star-half-stroke', 'sticky-note', 'stop-circle', 'sun', 'surprise', 'thumbs-down',
        'thumbs-up', 'times-circle', 'times-rectangle', 'tired', 'trash-alt', 'trash-can', 'truck', 'user',
        'user-alt', 'user-circle', 'user-large', 'vcard', 'window-close', 'window-maximize', 'window-minimize', 'window-restore',
        'xmark-circle',
        ];
        foreach ($tokens as $t) {
            if (str_starts_with($t, 'fa-') && in_array(substr($t, 3), $regular, true)) {
                return str_replace(['fa-solid', 'fas'], 'fa-regular', $classes);
            }
        }

        return $classes;
    }

    /** Social icon class; old image paths (e.g. homepage/social/facebook.svg) are mapped by file or network name. */
    public static function socialIconClass(?string $icon, ?string $name = null): string
    {
        $class = static::iconClass($icon);
        if ($class !== '') {
            return $class;
        }
        $map = [
            'facebook' => 'fa-brands fa-facebook-f',
            'instagram' => 'fa-brands fa-instagram',
            'pinterest' => 'fa-brands fa-pinterest-p',
            'youtube' => 'fa-brands fa-youtube',
            'linkedin' => 'fa-brands fa-linkedin-in',
            'twitter' => 'fa-brands fa-x-twitter',
            'tiktok' => 'fa-brands fa-tiktok',
            'whatsapp' => 'fa-brands fa-whatsapp',
        ];
        $haystack = strtolower($icon.' '.$name);
        foreach ($map as $key => $fa) {
            if (str_contains($haystack, $key)) {
                return $fa;
            }
        }

        return 'fa-solid fa-link';
    }

    public static function defaults(): array
    {
        return [
            'topbar' => [
                'phone' => '+971 4 2733291',
                'email' => 'sales@babji.com',
                'social' => [
                    ['name' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f', 'url' => 'https://www.facebook.com/BabjiLLC/'],
                    ['name' => 'Instagram', 'icon' => 'fa-brands fa-instagram', 'url' => 'https://www.instagram.com/babjitradingllc/'],
                    ['name' => 'Pinterest', 'icon' => 'fa-brands fa-pinterest-p', 'url' => '#'],
                    ['name' => 'YouTube', 'icon' => 'fa-brands fa-youtube', 'url' => 'https://www.youtube.com/@babjitradingllc/'],
                    ['name' => 'LinkedIn', 'icon' => 'fa-brands fa-linkedin-in', 'url' => 'https://www.linkedin.com/company/babji-trading-est-/'],
                ],
            ],
            'header' => [
                'logo' => 'images/logo.png',
                'search_placeholder' => 'Search by product name or SKU',
                'quote_text' => 'Request a Quote',
                'quote_url' => '/quote',
                'login_text' => 'Login',
                'login_url' => '/login',
                'login_enabled' => true,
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
                'slider_enabled' => false,
                'slides' => [
                    ['image' => 'images/hero.jpg', 'eyebrow' => '', 'title' => 'Holesaws Cutting & Grinding Wheels', 'subtitle' => 'All types of Holesaws, Cutting Saws & Grinding Wheels', 'button_text' => 'Shop Now', 'button_url' => '/products?q=holesaw'],
                ],
            ],
            'features' => [
                ['icon' => 'fa-solid fa-map-location-dot', 'title' => 'Dubai Base', 'caption' => 'Ras Al Khor Industrial Area', 'bold' => false],
                ['icon' => 'fa-solid fa-warehouse', 'title' => 'Trade Warehousing', 'caption' => 'Import and storage', 'bold' => true],
                ['icon' => 'fa-solid fa-truck', 'title' => 'UAE Supply', 'caption' => 'Local distribution', 'bold' => true],
                ['icon' => 'fa-solid fa-earth-americas', 'title' => 'Export Supply', 'caption' => 'Worldwide buyers', 'bold' => true],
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
                'tiles' => array_fill(0, 4, ['icon' => 'fa-solid fa-map-location-dot', 'title' => 'Import and warehousing', 'caption' => 'A broad hardware catalogue supported from Dubai.']),
            ],
            // Copy for the /products and /brands pages.
            'catalogue' => [
                'eyebrow' => 'Catalogue',
                'heading' => 'All products',
                'categories_title' => 'Categories',
                'brands_title' => 'Brands',
                'filters_label' => 'Filters',
                'empty_title' => 'No products found',
                'empty_text' => 'Try another name or SKU, pick a different category or brand, or ask us for a quote.',
            ],
            'brands_page' => [
                'eyebrow' => 'Partner brands',
                'heading' => 'Brands we supply',
                'subtitle' => 'Choose a brand to see its products.',
                'button_text' => 'View products',
                'empty_text' => 'Brands will appear here soon.',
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

