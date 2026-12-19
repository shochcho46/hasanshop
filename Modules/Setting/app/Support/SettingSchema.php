<?php

namespace Modules\Setting\Support;

use InvalidArgumentException;
use Modules\Setting\Http\Requests\UpdateCheckoutSettingsRequest;
use Modules\Setting\Http\Requests\UpdateCourierSettingsRequest;
use Modules\Setting\Http\Requests\UpdateDeliverySettingsRequest;
use Modules\Setting\Http\Requests\UpdateGeneralSettingsRequest;
use Modules\Setting\Http\Requests\UpdateInventorySettingsRequest;
use Modules\Setting\Http\Requests\UpdateNotificationSettingsRequest;
use Modules\Setting\Http\Requests\UpdatePagesSettingsRequest;
use Modules\Setting\Http\Requests\UpdatePaymentSettingsRequest;

/**
 * Single source of truth for every known setting: group, key, storage type,
 * default value and the admin form metadata (label, input, options, help).
 *
 * Types: string | bool | int | decimal | json | file | secret.
 * Secrets are encrypted at rest; decimals are stored as normalised "1200.00" strings.
 */
final class SettingSchema
{
    public const TYPES = ['string', 'bool', 'int', 'decimal', 'json', 'file', 'secret'];

    /**
     * @var array<string, array{label: string, icon: string, request: class-string}>
     */
    private const GROUPS = [
        'general' => ['label' => 'General', 'icon' => 'bi bi-shop', 'request' => UpdateGeneralSettingsRequest::class],
        'checkout' => ['label' => 'Checkout', 'icon' => 'bi bi-bag-check', 'request' => UpdateCheckoutSettingsRequest::class],
        'delivery' => ['label' => 'Delivery', 'icon' => 'bi bi-truck', 'request' => UpdateDeliverySettingsRequest::class],
        'payment' => ['label' => 'Payment', 'icon' => 'bi bi-credit-card', 'request' => UpdatePaymentSettingsRequest::class],
        'courier' => ['label' => 'Courier', 'icon' => 'bi bi-box-seam', 'request' => UpdateCourierSettingsRequest::class],
        'inventory' => ['label' => 'Inventory', 'icon' => 'bi bi-boxes', 'request' => UpdateInventorySettingsRequest::class],
        'notification' => ['label' => 'Notification', 'icon' => 'bi bi-bell', 'request' => UpdateNotificationSettingsRequest::class],
        // Phase 10: storefront policy pages (/page/{slug}). Plain text; blank lines separate paragraphs.
        'pages' => ['label' => 'Pages', 'icon' => 'bi bi-file-earmark-text', 'request' => UpdatePagesSettingsRequest::class],
    ];

    /**
     * Groups that keep their keys (stored values, types, defaults) but have no admin tab.
     * Courier keys are managed under Admin → Courier → Courier accounts; the stored courier.*
     * values remain as the legacy fallback and for "Import from Settings".
     *
     * @var list<string>
     */
    private const HIDDEN_GROUPS = ['courier'];

    /**
     * group => key => definition.
     * Definition keys: type, default, label, input (text|email|url|tel|textarea|number|switch|select|file|secret), options, help.
     */
    private const FIELDS = [
        'general' => [
            'store_name' => ['type' => 'string', 'default' => 'HasanShop', 'label' => 'Store name', 'input' => 'text'],
            'logo' => ['type' => 'file', 'default' => null, 'label' => 'Logo', 'input' => 'file', 'help' => 'jpg, jpeg, png, webp or svg, up to 2 MB.', 'accept' => '.jpg,.jpeg,.png,.webp,.svg'],
            'favicon' => ['type' => 'file', 'default' => null, 'label' => 'Favicon', 'input' => 'file', 'help' => 'ico or png, up to 1 MB.', 'accept' => '.ico,.png'],
            'phone' => ['type' => 'string', 'default' => null, 'label' => 'Phone', 'input' => 'tel'],
            'email' => ['type' => 'string', 'default' => null, 'label' => 'Email', 'input' => 'email'],
            'address' => ['type' => 'string', 'default' => null, 'label' => 'Address', 'input' => 'textarea'],
            'currency_symbol' => ['type' => 'string', 'default' => '৳', 'label' => 'Currency symbol', 'input' => 'text'],
            // Bangla i18n: the language new visitors see until they pick one with the বাংলা / English toggle.
            'default_locale' => ['type' => 'string', 'default' => 'en', 'label' => 'Default language', 'input' => 'select', 'options' => ['en' => 'English', 'bn' => 'বাংলা (Bangla)'], 'help' => 'Visitors can still switch with the বাংলা / English toggle; their choice is remembered.'],
            'timezone' => ['type' => 'string', 'default' => 'Asia/Dhaka', 'label' => 'Timezone', 'input' => 'select', 'options' => 'timezones'],
            'site_status' => ['type' => 'string', 'default' => 'live', 'label' => 'Site status', 'input' => 'select', 'options' => ['live' => 'Live', 'maintenance' => 'Maintenance'], 'help' => 'Maintenance closes the storefront. Admin pages stay available.'],
            'facebook' => ['type' => 'string', 'default' => null, 'label' => 'Facebook URL', 'input' => 'url'],
            'instagram' => ['type' => 'string', 'default' => null, 'label' => 'Instagram URL', 'input' => 'url'],
            'youtube' => ['type' => 'string', 'default' => null, 'label' => 'YouTube URL', 'input' => 'url'],
            'tiktok' => ['type' => 'string', 'default' => null, 'label' => 'TikTok URL', 'input' => 'url'],
            'hero_title' => ['type' => 'string', 'default' => null, 'label' => 'Hero title', 'input' => 'text'],
            'hero_subtitle' => ['type' => 'string', 'default' => null, 'label' => 'Hero subtitle', 'input' => 'textarea'],
            'hero_image' => ['type' => 'file', 'default' => null, 'label' => 'Hero image', 'input' => 'file', 'help' => 'jpg, jpeg, png or webp, up to 4 MB.', 'accept' => '.jpg,.jpeg,.png,.webp'],
            'announcement_text' => ['type' => 'string', 'default' => null, 'label' => 'Announcement text', 'input' => 'text'],
        ],
        'checkout' => [
            'guest_checkout_enabled' => ['type' => 'bool', 'default' => true, 'label' => 'Allow guest checkout', 'input' => 'switch'],
            'registration_enabled' => ['type' => 'bool', 'default' => true, 'label' => 'Allow customer registration', 'input' => 'switch'],
            'cod_enabled' => ['type' => 'bool', 'default' => true, 'label' => 'Cash on delivery', 'input' => 'switch'],
            'online_payment_enabled' => ['type' => 'bool', 'default' => false, 'label' => 'Online payment', 'input' => 'switch', 'help' => 'Shown at checkout only when a gateway is configured.'],
        ],
        'delivery' => [
            'default_fee' => ['type' => 'decimal', 'default' => '80.00', 'label' => 'Default delivery fee', 'input' => 'number'],
            'location_based_enabled' => ['type' => 'bool', 'default' => false, 'label' => 'Location-based fees (inside / outside Dhaka)', 'input' => 'switch'],
            'inside_dhaka_fee' => ['type' => 'decimal', 'default' => '70.00', 'label' => 'Inside Dhaka fee', 'input' => 'number'],
            'outside_dhaka_fee' => ['type' => 'decimal', 'default' => '130.00', 'label' => 'Outside Dhaka fee', 'input' => 'number'],
            'free_delivery_threshold' => ['type' => 'decimal', 'default' => null, 'label' => 'Free delivery threshold', 'input' => 'number', 'help' => 'Orders with a subtotal at or above this amount ship free. Leave empty to disable.'],
            'instructions' => ['type' => 'string', 'default' => null, 'label' => 'Delivery instructions', 'input' => 'textarea'],
        ],
        'payment' => [
            'gateway' => ['type' => 'string', 'default' => null, 'label' => 'Online gateway', 'input' => 'select', 'options' => ['' => 'None', 'sslcommerz' => 'SSLCommerz']],
            'sslcommerz_store_id' => ['type' => 'secret', 'default' => null, 'label' => 'SSLCommerz store ID', 'input' => 'secret'],
            'sslcommerz_store_password' => ['type' => 'secret', 'default' => null, 'label' => 'SSLCommerz store password', 'input' => 'secret'],
            'sandbox' => ['type' => 'bool', 'default' => true, 'label' => 'Sandbox mode', 'input' => 'switch'],
        ],
        'courier' => [
            'steadfast_enabled' => ['type' => 'bool', 'default' => false, 'label' => 'Enable Steadfast', 'input' => 'switch'],
            'steadfast_api_key' => ['type' => 'secret', 'default' => null, 'label' => 'Steadfast API key', 'input' => 'secret'],
            'steadfast_secret_key' => ['type' => 'secret', 'default' => null, 'label' => 'Steadfast secret key', 'input' => 'secret'],
            'steadfast_base_url' => ['type' => 'string', 'default' => 'https://portal.packzy.com/api/v1', 'label' => 'Steadfast base URL', 'input' => 'url'],
            'pickup_name' => ['type' => 'string', 'default' => null, 'label' => 'Pickup contact name', 'input' => 'text'],
            'pickup_phone' => ['type' => 'string', 'default' => null, 'label' => 'Pickup phone', 'input' => 'tel'],
            'pickup_address' => ['type' => 'string', 'default' => null, 'label' => 'Pickup address', 'input' => 'textarea'],
            'webhook_token' => ['type' => 'secret', 'default' => null, 'label' => 'Webhook bearer token', 'input' => 'secret', 'help' => 'The same token you configure in the Steadfast panel (at least 16 characters).'],
        ],
        'inventory' => [
            'enabled' => ['type' => 'bool', 'default' => true, 'label' => 'Track stock', 'input' => 'switch'],
            'low_stock_threshold' => ['type' => 'int', 'default' => 5, 'label' => 'Low stock threshold', 'input' => 'number'],
            'reservation_policy' => ['type' => 'string', 'default' => 'deduct_on_order', 'label' => 'Stock reservation policy', 'input' => 'select', 'options' => ['deduct_on_order' => 'Deduct stock when the order is placed']],
        ],
        'notification' => [
            'order_confirmation_sms' => ['type' => 'bool', 'default' => false, 'label' => 'Send order confirmation SMS', 'input' => 'switch'],
            'order_status_sms' => ['type' => 'bool', 'default' => false, 'label' => 'Send order status SMS', 'input' => 'switch'],
            'admin_new_order_email' => ['type' => 'bool', 'default' => false, 'label' => 'Email admin on new order', 'input' => 'switch'],
            'admin_notify_email' => ['type' => 'string', 'default' => null, 'label' => 'Admin notification email', 'input' => 'email'],
        ],
        'pages' => [
            'about' => ['type' => 'string', 'label' => 'About us', 'input' => 'textarea', 'help' => 'Shown at /page/about. Plain text; leave a blank line between paragraphs.',
                'default' => "We are an online shop based in Bangladesh. We choose every product we sell with care and price it fairly.\n\nOrder in a minute with just your name, mobile number and address. No account is needed, and you can pay with cash when your parcel arrives.\n\nQuestions? Call or message us any day and a real person will help."],
            'privacy' => ['type' => 'string', 'label' => 'Privacy policy', 'input' => 'textarea', 'help' => 'Shown at /page/privacy.',
                'default' => "We collect only what we need to deliver your order: your name, mobile number and delivery address, plus your email if you choose to give it.\n\nWe share your delivery details with our courier partner only to deliver your parcel. We never sell your information.\n\nOnline payments are processed by our payment gateway. We never see or store your card or mobile banking PIN.\n\nYou can ask us to update or delete your account information at any time."],
            'terms' => ['type' => 'string', 'label' => 'Terms and conditions', 'input' => 'textarea', 'help' => 'Shown at /page/terms.',
                'default' => "Prices are shown in Bangladeshi Taka and are confirmed when you place your order. The delivery fee is shown at checkout before you confirm.\n\nWe may call you to confirm an order before it ships. Orders we cannot confirm may be cancelled.\n\nProduct photos are for illustration; small differences in colour or packaging can happen.\n\nBy placing an order you agree to these terms."],
            'returns' => ['type' => 'string', 'label' => 'Return policy', 'input' => 'textarea', 'help' => 'Shown at /page/return-policy.',
                'default' => "Check your parcel when it arrives. If an item is damaged, wrong or missing, tell the delivery person or contact us within 3 days.\n\nUnused items in their original packaging can be returned within 7 days of delivery. We refund or replace the item once we receive it.\n\nDelivery fees are not refundable unless the mistake was ours."],
        ],
    ];

    /** Groups that have an admin settings tab (and route). @return list<string> */
    public static function groups(): array
    {
        return array_values(array_diff(array_keys(self::GROUPS), self::HIDDEN_GROUPS));
    }

    public static function hasGroup(string $group): bool
    {
        return isset(self::GROUPS[$group]);
    }

    /** @return array{label: string, icon: string, request: class-string} */
    public static function groupMeta(string $group): array
    {
        self::assertGroup($group);

        $meta = self::GROUPS[$group];
        $meta['label'] = self::translated("groups.{$group}", $meta['label']);

        return $meta;
    }

    /** @return class-string */
    public static function requestClass(string $group): string
    {
        return self::groupMeta($group)['request'];
    }

    /** @return array<string, array<string, mixed>> key => definition */
    public static function fields(string $group): array
    {
        self::assertGroup($group);

        $fields = [];

        foreach (self::FIELDS[$group] as $key => $field) {
            $fields[$key] = self::localize($group, $key, $field);
        }

        return $fields;
    }

    /** @return array<string, mixed>|null */
    public static function field(string $group, string $key): ?array
    {
        $field = self::FIELDS[$group][$key] ?? null;

        return $field === null ? null : self::localize($group, $key, $field);
    }

    /** Keys of the given type in a group. @return list<string> */
    public static function keysOfType(string $group, string $type): array
    {
        return array_keys(array_filter(self::fields($group), fn (array $f) => $f['type'] === $type));
    }

    /** Default value for "group.key", or null when unknown. */
    public static function defaultFor(string $group, string $key): mixed
    {
        return self::FIELDS[$group][$key]['default'] ?? null;
    }

    public static function typeFor(string $group, string $key): ?string
    {
        return self::FIELDS[$group][$key]['type'] ?? null;
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return self::FIELDS;
    }

    /** Lower-case group name for use inside sentences ("Save general settings"). */
    public static function groupNameLower(string $group): string
    {
        return self::translated("groups_lower.{$group}", strtolower(self::groupMeta($group)['label']));
    }

    /**
     * Bangla i18n: labels, help texts and option labels come from setting::settings in the
     * current locale. The English constants above stay as the fallback.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function localize(string $group, string $key, array $field): array
    {
        $field['label'] = self::translated("fields.{$group}.{$key}.label", $field['label']);

        if (isset($field['help'])) {
            $field['help'] = self::translated("fields.{$group}.{$key}.help", $field['help']);
        }

        if (is_array($field['options'] ?? null)) {
            foreach ($field['options'] as $value => $label) {
                $optionKey = $value === '' ? 'none' : $value;
                $field['options'][$value] = self::translated("options.{$group}.{$key}.{$optionKey}", $label);
            }
        }

        return $field;
    }

    private static function translated(string $path, string $fallback): string
    {
        $key = "setting::settings.{$path}";

        return function_exists('trans') && app()->bound('translator') && app('translator')->has($key)
            ? (string) __($key)
            : $fallback;
    }

    private static function assertGroup(string $group): void
    {
        if (! isset(self::GROUPS[$group])) {
            throw new InvalidArgumentException("Unknown settings group [{$group}].");
        }
    }
}
