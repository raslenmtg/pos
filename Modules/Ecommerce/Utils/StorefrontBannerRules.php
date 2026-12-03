<?php

namespace Modules\Ecommerce\Utils;

/**
 * Framework-free rules for the storefront banners (carousel slides and
 * offer tiles): limits, link sanitising and re-ordering.
 *
 * Everything that ends up in an href or a file path is checked here, both when
 * a banner is saved and again when it is read back for the public storefront.
 */
class StorefrontBannerRules
{
    public const TYPES = [
        'slide' => 'Carrousel',
        'promo' => 'Offre',
    ];

    /** Maximum number of banners per type and business. */
    public const MAX = [
        'slide' => 10,
        'promo' => 8,
    ];

    /** Minimum image width in px, per type. */
    public const MIN_WIDTH = [
        'slide' => 1200,
        'promo' => 300,
    ];

    public const LINK_TYPES = [
        'none'     => 'Aucun lien',
        'product'  => 'Un produit',
        'category' => 'Une catégorie',
        'url'      => 'Une adresse web',
    ];

    public const TITLE_MAX = 120;

    public const IMAGE_PATTERN = '/^[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/';

    public static function isType($value): bool
    {
        return is_string($value) && isset(self::TYPES[$value]);
    }

    public static function cleanTitle($value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) $value) ?? '';
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return mb_substr($value, 0, self::TITLE_MAX);
    }

    public static function safeImageName($value): string
    {
        return is_string($value) && preg_match(self::IMAGE_PATTERN, $value) ? $value : '';
    }

    /** Only absolute http(s) addresses; anything else becomes ''. */
    public static function safeUrl($value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $url = trim($value);

        if (strlen($url) > 255 || ! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
    }

    /**
     * Whitelist the link fields. Fields that do not belong to the chosen link
     * type are nulled, and a link without a usable target falls back to "none".
     *
     * @return array{link_type: string, product_id: ?int, category_id: ?int, url: ?string}
     */
    public static function normalizeLink(array $input): array
    {
        $type = $input['link_type'] ?? 'none';
        $type = is_string($type) && isset(self::LINK_TYPES[$type]) ? $type : 'none';

        $out = ['link_type' => 'none', 'product_id' => null, 'category_id' => null, 'url' => null];

        if ($type === 'product') {
            $id = self::positiveInt($input['product_id'] ?? null);
            if ($id !== null) {
                $out['link_type'] = 'product';
                $out['product_id'] = $id;
            }
        } elseif ($type === 'category') {
            $id = self::positiveInt($input['category_id'] ?? null);
            if ($id !== null) {
                $out['link_type'] = 'category';
                $out['category_id'] = $id;
            }
        } elseif ($type === 'url') {
            $url = self::safeUrl($input['url'] ?? null);
            if ($url !== '') {
                $out['link_type'] = 'url';
                $out['url'] = $url;
            }
        }

        return $out;
    }

    /**
     * Move one id up or down in an ordered list of ids.
     * Unknown ids, invalid directions and moves past either end change nothing.
     *
     * @param  int[]  $ids
     * @return int[]
     */
    public static function reorder(array $ids, int $id, string $direction): array
    {
        $ids = array_values(array_map('intval', $ids));
        $index = array_search($id, $ids, true);

        if ($index === false) {
            return $ids;
        }

        $target = $direction === 'up' ? $index - 1 : ($direction === 'down' ? $index + 1 : $index);

        if ($target < 0 || $target >= count($ids) || $target === $index) {
            return $ids;
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        return $ids;
    }

    private static function positiveInt($value): ?int
    {
        // (string) true is "1", so booleans must be rejected explicitly
        if (! is_scalar($value) || is_bool($value) || ! ctype_digit((string) $value)) {
            return null;
        }

        $n = (int) $value;

        return $n > 0 ? $n : null;
    }
}
