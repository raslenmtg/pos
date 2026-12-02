<?php

namespace Modules\Ecommerce\Utils;

/**
 * Framework-free logic behind the Storefront Customizer:
 * defaults, input sanitising, and the values derived from the settings
 * (CSS variables, grid classes, readable text colours ...).
 *
 * Colours are written into a <style> block and URLs into href attributes, so
 * everything is validated here — both when settings are saved and again when
 * they are read back from the database.
 *
 * The defaults reproduce the storefront as it looked before the customizer
 * existed (same colours, font and layout; only the small "Ajouter" button's
 * corner radius moves from 6px to the shared 8px), so a business that never
 * customizes sees no meaningful change.
 */
class StorefrontTheme
{
    public const FONTS = [
        'segoe' => [
            'label'  => 'Système (Segoe UI)',
            'stack'  => "'Segoe UI', Arial, sans-serif",
            'google' => null,
        ],
        'inter' => [
            'label'  => 'Inter',
            'stack'  => "'Inter', 'Segoe UI', Arial, sans-serif",
            'google' => 'Inter:wght@400;600;700',
        ],
        'poppins' => [
            'label'  => 'Poppins',
            'stack'  => "'Poppins', 'Segoe UI', Arial, sans-serif",
            'google' => 'Poppins:wght@400;600;700',
        ],
        'roboto' => [
            'label'  => 'Roboto',
            'stack'  => "'Roboto', 'Segoe UI', Arial, sans-serif",
            'google' => 'Roboto:wght@400;500;700',
        ],
        'cairo' => [
            'label'  => 'Cairo (compatible arabe)',
            'stack'  => "'Cairo', 'Segoe UI', Arial, sans-serif",
            'google' => 'Cairo:wght@400;600;700',
        ],
    ];

    public const BUTTON_STYLES = [
        'rounded' => ['label' => 'Arrondis', 'radius' => '8px'],
        'pill'    => ['label' => 'Pilule',   'radius' => '999px'],
        'square'  => ['label' => 'Carrés',   'radius' => '0'],
    ];

    public const CARD_STYLES = [
        'shadow' => 'Ombre légère',
        'border' => 'Bordure fine',
        'flat'   => 'Sans ombre',
    ];

    public const PER_ROW = [2, 3, 4];

    /** seconds between two carousel slides (0 = manual only) => label */
    public const CAROUSEL_INTERVALS = [
        0 => 'Manuel (sans défilement)',
        3 => '3 secondes',
        5 => '5 secondes',
        8 => '8 secondes',
    ];

    public const COLOR_KEYS = ['primary_color', 'secondary_color', 'dark_color', 'background_color'];

    public const BOOL_KEYS = [
        'show_logo_nav',
        'show_search',
        'show_add_to_cart',
        'show_hero',
        'announcement_enabled',
        'show_contact',
        'show_categories',
        'show_brands',
    ];

    public const URL_KEYS = ['facebook_url', 'instagram_url'];

    /** text setting => max length */
    public const TEXT_LIMITS = [
        'hero_title'        => 80,
        'hero_subtitle'     => 160,
        'announcement_text' => 160,
        'about_text'        => 400,
        'checkout_note'     => 300,
        'success_message'   => 300,
        'meta_description'  => 160,
    ];

    /** text settings that may contain line breaks */
    private const MULTILINE_KEYS = ['about_text'];

    private const COL_CLASSES = [
        2 => 'col-xs-6 col-sm-6 col-md-6',
        3 => 'col-xs-6 col-sm-4 col-md-4',
        4 => 'col-xs-6 col-sm-4 col-md-3',
    ];

    public static function defaults(): array
    {
        return [
            // Appearance
            'primary_color'    => '#1a73e8',
            'secondary_color'  => '#0d47a1', // end of the hero gradient
            'dark_color'       => '#2d3a4b', // brand name, footer, announcement bar
            'background_color' => '#f5f6fa',
            'font'             => 'segoe',
            'button_style'     => 'rounded',
            'card_style'       => 'shadow',

            // Banner
            'show_hero'            => true,
            'hero_title'           => '', // empty = business name
            'hero_subtitle'        => 'Découvrez nos produits et commandez en ligne',
            'hero_image'           => '', // file name inside uploads/storefront
            'announcement_enabled' => false,
            'announcement_text'    => '',

            // Catalogue
            'products_per_row' => 4,
            'show_search'      => true,
            'show_add_to_cart' => true,
            'show_logo_nav'    => false,
            'show_categories'  => true,  // category menu under the header
            'show_brands'      => true,  // brand filter above the product grid
            'carousel_interval' => 5,    // seconds, 0 = manual

            // Footer
            'about_text'      => '',
            'show_contact'    => true,
            'facebook_url'    => '',
            'instagram_url'   => '',
            'whatsapp_number' => '',

            // Checkout
            'checkout_note'   => 'Paiement à la livraison. Vous serez contacté pour confirmer votre commande.',
            'success_message' => 'Merci pour votre commande. Nous vous contacterons prochainement pour confirmer la livraison.',

            // SEO
            'meta_description' => '',
        ];
    }

    /**
     * Whitelist + sanitise arbitrary input into a complete settings array.
     * Unknown keys are dropped, invalid values fall back to the default.
     */
    public static function normalize(array $input): array
    {
        $out = self::defaults();

        foreach (self::COLOR_KEYS as $key) {
            if (isset($input[$key]) && is_string($input[$key]) && preg_match('/^#[0-9a-fA-F]{6}$/', $input[$key])) {
                $out[$key] = strtolower($input[$key]);
            }
        }

        foreach (self::BOOL_KEYS as $key) {
            if (array_key_exists($key, $input)) {
                $bool = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($bool !== null) {
                    $out[$key] = $bool;
                }
            }
        }

        if (isset($input['font']) && is_string($input['font']) && isset(self::FONTS[$input['font']])) {
            $out['font'] = $input['font'];
        }
        if (isset($input['button_style']) && is_string($input['button_style']) && isset(self::BUTTON_STYLES[$input['button_style']])) {
            $out['button_style'] = $input['button_style'];
        }
        if (isset($input['card_style']) && is_string($input['card_style']) && isset(self::CARD_STYLES[$input['card_style']])) {
            $out['card_style'] = $input['card_style'];
        }

        $per_row = is_scalar($input['products_per_row'] ?? null) ? (int) $input['products_per_row'] : 0;
        if (in_array($per_row, self::PER_ROW, true)) {
            $out['products_per_row'] = $per_row;
        }

        $interval = $input['carousel_interval'] ?? null;
        if (is_scalar($interval) && is_numeric($interval) && isset(self::CAROUSEL_INTERVALS[(int) $interval])
            && (string) (int) $interval === trim((string) $interval)) {
            $out['carousel_interval'] = (int) $interval;
        }

        foreach (self::TEXT_LIMITS as $key => $max) {
            if (array_key_exists($key, $input) && is_scalar($input[$key])) {
                $out[$key] = self::cleanText((string) $input[$key], $max, in_array($key, self::MULTILINE_KEYS, true));
            }
        }

        foreach (self::URL_KEYS as $key) {
            if (array_key_exists($key, $input) && is_string($input[$key])) {
                $url = trim($input[$key]);
                $valid = strlen($url) <= 255
                    && preg_match('#^https?://#i', $url)
                    && filter_var($url, FILTER_VALIDATE_URL) !== false;
                $out[$key] = $valid ? $url : '';
            }
        }

        if (array_key_exists('whatsapp_number', $input) && is_scalar($input['whatsapp_number'])) {
            $out['whatsapp_number'] = self::cleanWhatsapp((string) $input['whatsapp_number']);
        }

        if (isset($input['hero_image']) && is_string($input['hero_image'])
            && preg_match('/^[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/', $input['hero_image'])) {
            $out['hero_image'] = $input['hero_image'];
        }

        return $out;
    }

    /**
     * Settings + everything the Blade views need (already safe to print).
     */
    public static function view(array $settings): array
    {
        $s = self::normalize($settings);

        $s['primary_dark'] = self::darken($s['primary_color'], 0.18);
        $s['on_primary'] = self::isLight($s['primary_color']) ? '#1f2933' : '#ffffff';

        $dark_is_light = self::isLight($s['dark_color']);
        $s['footer_text'] = $dark_is_light ? '#4a5568' : '#adb5bd';
        $s['footer_heading'] = $dark_is_light ? '#1f2933' : '#ffffff';

        $font = self::FONTS[$s['font']];
        $s['font_stack'] = $font['stack'];
        $s['font_href'] = $font['google']
            ? 'https://fonts.googleapis.com/css2?family='.$font['google'].'&display=swap'
            : null;

        $s['radius'] = self::BUTTON_STYLES[$s['button_style']]['radius'];
        $s['col_class'] = self::COL_CLASSES[$s['products_per_row']];

        // Bootstrap carousel data-interval: milliseconds, or the string "false" to stop auto-play
        $s['carousel_data_interval'] = $s['carousel_interval'] > 0 ? (string) ($s['carousel_interval'] * 1000) : 'false';

        $s['hero_overlay'] = 'linear-gradient(135deg, '
            .self::rgba($s['primary_color'], 0.85).' 0%, '
            .self::rgba($s['secondary_color'], 0.85).' 100%)';

        $s['whatsapp_url'] = $s['whatsapp_number'] !== '' ? 'https://wa.me/'.$s['whatsapp_number'] : '';

        $s['css_vars'] = ':root{'
            .'--ec-primary:'.$s['primary_color'].';'
            .'--ec-primary-dark:'.$s['primary_dark'].';'
            .'--ec-secondary:'.$s['secondary_color'].';'
            .'--ec-dark:'.$s['dark_color'].';'
            .'--ec-bg:'.$s['background_color'].';'
            .'--ec-on-primary:'.$s['on_primary'].';'
            .'--ec-footer-text:'.$s['footer_text'].';'
            .'--ec-footer-heading:'.$s['footer_heading'].';'
            .'--ec-radius:'.$s['radius'].';'
            .'--ec-font:'.$s['font_stack'].';'
            .'}';

        return $s;
    }

    /** @return int[] [r, g, b] for a validated #rrggbb colour */
    public static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    public static function darken(string $hex, float $factor): string
    {
        [$r, $g, $b] = self::rgb($hex);
        $keep = 1 - $factor;

        return sprintf('#%02x%02x%02x', (int) round($r * $keep), (int) round($g * $keep), (int) round($b * $keep));
    }

    public static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return "rgba($r, $g, $b, $alpha)";
    }

    /** Perceived brightness (YIQ): true when dark text is needed on top of this colour. */
    public static function isLight(string $hex): bool
    {
        [$r, $g, $b] = self::rgb($hex);

        return (($r * 299) + ($g * 587) + ($b * 114)) / 1000 >= 160;
    }

    private static function cleanText(string $value, int $max, bool $multiline): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        if ($multiline) {
            $value = trim(preg_replace("/\n{3,}/", "\n\n", $value) ?? '');
        } else {
            $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        }

        return mb_substr($value, 0, $max);
    }

    /**
     * wa.me needs digits only, in international format. An 8-digit number is
     * taken as a Tunisian local number and completed with the 216 prefix.
     */
    private static function cleanWhatsapp(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $digits = preg_replace('/^00/', '', $digits) ?? '';

        if (strlen($digits) === 8) {
            $digits = '216'.$digits;
        }

        return (strlen($digits) >= 10 && strlen($digits) <= 15) ? $digits : '';
    }
}
