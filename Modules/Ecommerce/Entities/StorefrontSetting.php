<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Utils\StorefrontTheme;

/**
 * One row per business: the Storefront Customizer settings, stored as JSON.
 *
 * Kept in its own table on purpose: business.common_settings is overwritten
 * wholesale every time the general business settings form is saved.
 */
class StorefrontSetting extends Model
{
    protected $table = 'ecommerce_storefront_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'settings' => 'array',
    ];

    protected static function booted()
    {
        static::saved(function (self $row) {
            Cache::forget(self::cacheKey($row->business_id));
        });

        static::deleted(function (self $row) {
            Cache::forget(self::cacheKey($row->business_id));
        });
    }

    public static function cacheKey($business_id): string
    {
        return 'ecom_storefront_theme_'.$business_id;
    }

    /**
     * Complete, sanitised settings straight from the database
     * (used by the admin form, never cached).
     */
    public static function forBusiness($business_id): array
    {
        $row = static::where('business_id', $business_id)->first();

        return StorefrontTheme::normalize($row->settings ?? []);
    }

    /**
     * Settings + derived values for the public storefront.
     * Cached per business and cleared whenever the row is saved or deleted.
     *
     * If the table is missing (code deployed before `php artisan migrate`) or the
     * lookup fails, the store keeps working with the default look.
     */
    public static function themeFor($business_id): array
    {
        try {
            return Cache::remember(self::cacheKey($business_id), 600, function () use ($business_id) {
                return StorefrontTheme::view(self::forBusiness($business_id));
            });
        } catch (\Throwable $e) {
            Log::warning('Storefront customizer: using default theme. '.$e->getMessage());

            return StorefrontTheme::view([]);
        }
    }

    public static function saveFor($business_id, array $settings): self
    {
        return static::updateOrCreate(
            ['business_id' => $business_id],
            ['settings' => StorefrontTheme::normalize($settings)]
        );
    }
}
