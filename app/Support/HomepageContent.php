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

        if (is_array($content['nav'] ?? null)) {
            $content['nav'] = array_map([static::class, 'normalizeNavItem'], $content['nav']);
        }

        $items = Testimonial::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        if ($items->isNotEmpty() || SiteSetting::where('key', 'testimonials')->exists()) {
            $content['testimonials']['items'] = $items->map(fn (Testimonial $t) => [
                'name' => $t->name,
                'role' => $t->role,
                'avatar' => $t->avatar,
                'quote' => $t->quote,
                'stars' => $t->stars,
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

    /** Dedicated paths for well-known CMS pages; everything else uses /page/{slug}. */
    public static function pagePath(string $slug): string
    {
        return match ($slug) {
            'about' => '/about',
            'contact' => '/contact',
            'quote' => '/quote',
            'trade-accounts' => '/trade-accounts',
            'career' => '/career',
            'terms' => '/terms',
            'privacy' => '/privacy',
            'return-policy' => '/return-policy',
            default => '/page/'.$slug,
        };
    }

    /** Ensure a nav item has a usable url (and type) before saving. */
    public static function normalizeNavItem(array $item): array
    {
        $type = ($item['type'] ?? '') === 'page' ? 'page' : 'custom';
        $item['type'] = $type;
        $item['new_tab'] = (bool) ($item['new_tab'] ?? false);
        if ($type === 'page') {
            $slug = (string) ($item['page_slug'] ?? '');
            $item['page_slug'] = $slug;
            $item['url'] = $slug !== '' ? static::pagePath($slug) : ($item['url'] ?? '/');
        } else {
            $item['page_slug'] = null;
            $item['url'] = (string) ($item['url'] ?? '/');
        }
        $item['label'] = (string) ($item['label'] ?? 'Link');

        return $item;
    }

    public static function navHref(array $item): string
    {
        if (($item['type'] ?? '') === 'page' && filled($item['page_slug'] ?? null)) {
            return static::pagePath((string) $item['page_slug']);
        }
        $url = (string) ($item['url'] ?? '/');
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || str_starts_with($url, '#')) {
            return $url;
        }

        return $url === '' ? '/' : (str_starts_with($url, '/') ? $url : '/'.$url);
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
                ['label' => 'Home', 'type' => 'custom', 'url' => '/', 'new_tab' => false],
                ['label' => 'About us', 'type' => 'page', 'page_slug' => 'about', 'url' => '/about', 'new_tab' => false],
                ['label' => 'Catalogue', 'type' => 'custom', 'url' => '/catalogue', 'new_tab' => false],
                ['label' => 'Our Products', 'type' => 'custom', 'url' => '/products', 'new_tab' => false],
                ['label' => 'New Stock Arrivals', 'type' => 'custom', 'url' => '/new-arrivals', 'new_tab' => false],
                ['label' => 'Special Offers', 'type' => 'custom', 'url' => '/offers', 'new_tab' => false],
                ['label' => 'Stock Clearance', 'type' => 'custom', 'url' => '/stock-clearance', 'new_tab' => false],
                ['label' => 'Contact us', 'type' => 'page', 'page_slug' => 'contact', 'url' => '/contact', 'new_tab' => false],
            ],
            'hero' => [
                'title' => 'Holesaws Cutting & Grinding Wheels',
                'subtitle' => 'All types of Holesaws, Cutting Saws & Grinding Wheels',
                'image' => 'homepage/hero.jpg',
                'button_text' => 'Shop Now',
                'button_url' => '/products?q=holesaw',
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
                'subtitle' => 'Popular stock lines for workshops and trade buyers. Ask for current availability and trade pricing.',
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
                'tiles' => [
                    ['icon' => 'fa-solid fa-ship', 'title' => 'Import sourcing', 'caption' => 'Hardware and fittings sourced for UAE trade buyers.'],
                    ['icon' => 'fa-solid fa-warehouse', 'title' => 'Warehousing', 'caption' => 'Stock held in Ras Al Khor for fast fulfilment.'],
                    ['icon' => 'fa-solid fa-truck', 'title' => 'Local supply', 'caption' => 'Distribution across Dubai and the wider UAE.'],
                    ['icon' => 'fa-solid fa-earth-americas', 'title' => 'Export supply', 'caption' => 'Reliable shipping for regional and overseas buyers.'],
                ],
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
                'subtitle' => 'Well-stocked lines that trade buyers reorder often. Confirm pricing and availability with sales.',
            ],
            'ordering' => [
                'eyebrow' => 'Ordering',
                'heading' => 'How ordering works',
                'steps' => [
                    ['title' => 'Browse', 'caption' => 'Find a product by name, category or SKU.'],
                    ['title' => 'Request a quote', 'caption' => 'Send SKUs and quantities through the quote form.'],
                    ['title' => 'Confirm pricing', 'caption' => 'Receive pricing and availability from the team.'],
                    ['title' => 'Arrange supply', 'caption' => 'Choose delivery or collection.'],
                ],
            ],
            'testimonials' => [
                'eyebrow' => 'Trade relationships',
                'heading' => 'Testimonials',
                'items' => [
                    ['name' => 'Khalid Al Mansoori', 'role' => 'Workshop manager, Dubai', 'avatar' => 'images/avatars/olivia-carter.png', 'quote' => 'Reliable stock and clear trade pricing. When we need hinges, slides or cutting discs, Babji usually has what we need ready to collect.', 'stars' => 5],
                    ['name' => 'Priya Nair', 'role' => 'Procurement, furniture manufacturer', 'avatar' => 'images/avatars/ethan-miller.png', 'quote' => 'We buy fasteners and fittings in volume. Quotes come back quickly and the team understands trade quantities.', 'stars' => 5],
                    ['name' => 'Ahmed Hassan', 'role' => 'Site supervisor, Al Ain', 'avatar' => 'images/avatars/ahmed-ali.png', 'quote' => 'Good range of tools and consumables under one roof. Export packing for our Oman jobs has been consistent.', 'stars' => 5],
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
                        ['label' => 'Careers', 'url' => '/career'],
                        ['label' => 'Contact us', 'url' => '/contact'],
                    ]],
                    ['title' => 'Products', 'links' => [
                        ['label' => 'Hinges and slides', 'url' => '/products?q=hinge'],
                        ['label' => 'Fasteners and fixings', 'url' => '/products?q=screw'],
                        ['label' => 'Edge banding and seals', 'url' => '/products?q=edge'],
                        ['label' => 'Cutting and drilling', 'url' => '/products?q=drill'],
                        ['label' => 'View all categories', 'url' => '/products'],
                    ]],
                    ['title' => 'Policies', 'links' => [
                        ['label' => 'Privacy policy', 'url' => '/privacy'],
                        ['label' => 'Terms of use', 'url' => '/terms'],
                        ['label' => 'Return policy', 'url' => '/return-policy'],
                    ]],
                ],
                'contact_title' => 'Contact',
                'address' => 'P.O.Box 27757, 18th Street, Ras al Khor Industrial Area 2, Al Aweer, Dubai, UAE.',
                'address_url' => 'https://maps.google.com/?q=Babji+Trading+LLC+Ras+Al+Khor+Dubai',
                'email' => 'sales@babji.com',
                'phone' => '+971 4 2733291',
                'copyright' => '© babji '.date('Y').' - All rights reserved',
                'credit_label' => 'Site by: Bohradevelopers',
                'credit_url' => 'https://bohradevelopers.com',
            ],
        ];
    }
}
