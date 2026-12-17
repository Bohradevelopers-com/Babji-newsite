<?php

namespace App\Support;

use App\Models\PaymentBank;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Site-wide settings (contact, WhatsApp, enquire) stored in site_settings under key "general".
 */
class SiteContent
{
    public const CACHE_KEY = 'site_general_content';

    public const KEY = 'general';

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

    public static function build(): array
    {
        $defaults = static::defaults();
        $row = SiteSetting::where('key', static::KEY)->first();
        if (! $row || ! is_array($row->value)) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $row->value);
    }

    public static function defaults(): array
    {
        $home = HomepageContent::defaults();

        return [
            'whatsapp_number' => '971506534592',
            'whatsapp_label' => 'Enquire on WhatsApp',
            'enquire_email' => $home['footer']['email'] ?? 'sales@babji.com',
            'enquire_email_label' => 'Enquire on Email',
            'show_floating_whatsapp' => true,
            'company_name' => 'Babji Trading LLC',
            'contact' => [
                'eyebrow' => 'Get in touch',
                'heading' => 'Contact us',
                'intro' => 'Tell us what you need. Our trade team will reply with availability and pricing.',
                'success' => 'Thanks — your message is with the team. We will reply shortly.',
            ],
            'quote' => [
                'eyebrow' => 'Trade pricing',
                'heading' => 'Request a quote',
                'intro' => 'Share the products or SKUs you need and we will send trade pricing.',
                'success' => 'Quote request received. Our team will confirm pricing and availability.',
            ],
            'trade' => [
                'eyebrow' => 'Wholesale',
                'heading' => 'Trade accounts',
                'intro' => 'Apply for a trade account for segment pricing and priority supply.',
                'success' => 'Application received. We will review and get back to you.',
            ],
            'login' => [
                'eyebrow' => 'Customers',
                'heading' => 'Customer login',
                'intro' => 'Sign in to see your Wholesale, B2B or B2C pricing.',
            ],
            'vat_percent' => 0,
            'delivery_fee' => 0,
            'delivery_free_above' => 0,
            'wishlist' => [
                'eyebrow' => 'Saved items',
                'heading' => 'Wishlist',
                'intro' => 'Saved products stay on this device. Request a quote when you are ready.',
                'empty' => 'No saved products yet. Browse the catalogue and tap the heart on a product.',
            ],
            'cart_enabled' => false,
            'cod_enabled' => true,
            'bank_transfer_enabled' => true,
            'bank_transfer_disclaimer' => 'After placing your order, please transfer the total to the selected bank account and email the payment receipt to sales so we can confirm your order.',
            'checkout_success' => 'Thank you — your order is with our team. We will confirm shortly.',
            'cart' => [
                'eyebrow' => 'Your basket',
                'heading' => 'Cart',
                'intro' => 'Review items before checkout. Products without cart enabled still use Request a Quote.',
                'empty' => 'Your cart is empty. Browse the catalogue and add products that support checkout.',
            ],
            'checkout' => [
                'eyebrow' => 'Checkout',
                'heading' => 'Checkout',
                'intro' => 'Enter your details and choose an available payment method.',
            ],
            'compare' => [
                'eyebrow' => 'Compare',
                'heading' => 'Compare products',
                'intro' => 'Side-by-side comparison is not available yet. Browse the catalogue and request a quote for the items you need.',
            ],
            'register' => [
                'eyebrow' => 'Customers',
                'heading' => 'Create account',
                'intro' => 'Register for a customer account. New accounts use B2C pricing; ask Babji for Wholesale or B2B.',
            ],
            'catalogue_request' => [
                'eyebrow' => 'Products catalogue',
                'heading' => 'Request our catalogue',
                'intro' => 'Leave your details and our team will contact you with the product catalogue.',
                'button_text' => 'Request catalogue',
                'success' => 'Thanks — we have your request and will contact you with the catalogue shortly.',
            ],
        ];
    }

    public static function whatsappUrl(?string $message = null): string
    {
        $number = preg_replace('/\D+/', '', (string) (static::get()['whatsapp_number'] ?? ''));
        $url = 'https://wa.me/'.$number;
        if ($message) {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }

    public static function enquireEmail(): string
    {
        return (string) (static::get()['enquire_email'] ?? 'sales@babji.com');
    }

    public static function cartEnabled(): bool
    {
        return filter_var(static::get()['cart_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public static function codEnabled(): bool
    {
        return filter_var(static::get()['cod_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public static function bankTransferEnabled(): bool
    {
        if (! filter_var(static::get()['bank_transfer_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        // Flag alone is not enough — checkout needs at least one active bank account.
        return PaymentBank::query()->active()->exists();
    }

    public static function bankTransferDisclaimer(): string
    {
        return (string) (static::get()['bank_transfer_disclaimer'] ?? '');
    }

    public static function vatPercent(): float
    {
        return max(0, (float) (static::get()['vat_percent'] ?? 0));
    }

    public static function deliveryFee(): float
    {
        return max(0, (float) (static::get()['delivery_fee'] ?? 0));
    }

    public static function deliveryFreeAbove(): float
    {
        return max(0, (float) (static::get()['delivery_free_above'] ?? 0));
    }

    public static function cartDeliveryAmount(float $subtotal): float
    {
        $fee = static::deliveryFee();
        $freeAbove = static::deliveryFreeAbove();

        if ($fee <= 0) {
            return 0.0;
        }

        if ($freeAbove > 0 && $subtotal >= $freeAbove) {
            return 0.0;
        }

        return round($fee, 2);
    }

    /** VAT is calculated on subtotal + delivery (UAE-style). */
    public static function cartVatAmount(float $subtotal): float
    {
        $taxable = $subtotal + static::cartDeliveryAmount($subtotal);

        return round($taxable * (static::vatPercent() / 100), 2);
    }

    public static function cartGrandTotal(float $subtotal): float
    {
        return round($subtotal + static::cartDeliveryAmount($subtotal) + static::cartVatAmount($subtotal), 2);
    }
}
