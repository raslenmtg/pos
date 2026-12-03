<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Business;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Ecommerce\Entities\StorefrontSetting;
use Modules\Ecommerce\Utils\StorefrontTheme;

class StorefrontCustomizerController extends Controller
{
    private const IMAGE_DIR = 'uploads/storefront';

    private const IMAGE_PATTERN = '/^[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/';

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $business = Business::findOrFail($business_id);
        $settings = StorefrontSetting::forBusiness($business_id);

        $store_url = $business->online_store_subdomain
            ? route('ecom.dev.index', $business->online_store_subdomain)
            : null;

        $hero_url = $settings['hero_image'] !== ''
            ? asset(self::IMAGE_DIR.'/'.$settings['hero_image'])
            : null;

        $fonts = StorefrontTheme::FONTS;
        $button_styles = StorefrontTheme::BUTTON_STYLES;
        $card_styles = StorefrontTheme::CARD_STYLES;
        $per_row_options = StorefrontTheme::PER_ROW;
        $carousel_intervals = StorefrontTheme::CAROUSEL_INTERVALS;

        return view('ecommerce::customizer.index', compact(
            'business',
            'settings',
            'store_url',
            'hero_url',
            'fonts',
            'button_styles',
            'card_styles',
            'per_row_options',
            'carousel_intervals'
        ));
    }

    public function update(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $color = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $link = ['nullable', 'url', 'starts_with:http://,https://', 'max:255'];

        $request->validate([
            'primary_color'    => $color,
            'secondary_color'  => $color,
            'dark_color'       => $color,
            'background_color' => $color,
            'font'             => ['required', Rule::in(array_keys(StorefrontTheme::FONTS))],
            'button_style'     => ['required', Rule::in(array_keys(StorefrontTheme::BUTTON_STYLES))],
            'card_style'       => ['required', Rule::in(array_keys(StorefrontTheme::CARD_STYLES))],
            'products_per_row' => ['required', Rule::in(StorefrontTheme::PER_ROW)],
            'carousel_interval' => ['required', Rule::in(array_keys(StorefrontTheme::CAROUSEL_INTERVALS))],
            'hero_title'       => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['hero_title']],
            'hero_subtitle'     => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['hero_subtitle']],
            'announcement_text' => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['announcement_text']],
            'about_text'        => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['about_text']],
            'checkout_note'     => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['checkout_note']],
            'success_message'   => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['success_message']],
            'meta_description'  => ['nullable', 'string', 'max:'.StorefrontTheme::TEXT_LIMITS['meta_description']],
            'facebook_url'      => $link,
            'instagram_url'     => $link,
            'whatsapp_number'   => ['nullable', 'regex:/^[0-9 +().\-]{8,20}$/'],
            'hero_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], [
            'primary_color'     => 'couleur principale',
            'secondary_color'   => 'couleur secondaire',
            'dark_color'        => 'couleur foncée',
            'background_color'  => 'couleur de fond',
            'font'              => 'police',
            'button_style'      => 'style des boutons',
            'card_style'        => 'style des cartes produit',
            'products_per_row'  => 'produits par ligne',
            'carousel_interval' => 'vitesse du carrousel',
            'hero_title'       => 'titre de la bannière',
            'hero_subtitle'     => 'sous-titre de la bannière',
            'announcement_text' => 'texte du bandeau d\'annonce',
            'about_text'        => 'texte « À propos »',
            'checkout_note'     => 'note de commande',
            'success_message'   => 'message de confirmation',
            'meta_description'  => 'description (SEO)',
            'facebook_url'      => 'lien Facebook',
            'instagram_url'     => 'lien Instagram',
            'whatsapp_number'   => 'numéro WhatsApp',
            'hero_image'        => 'image de la bannière',
        ]);

        try {
            $current = StorefrontSetting::forBusiness($business_id);

            $input = $request->only(array_merge(
                StorefrontTheme::COLOR_KEYS,
                StorefrontTheme::URL_KEYS,
                array_keys(StorefrontTheme::TEXT_LIMITS),
                ['font', 'button_style', 'card_style', 'products_per_row', 'carousel_interval', 'whatsapp_number']
            ));

            // Unchecked checkboxes are absent from the request
            foreach (StorefrontTheme::BOOL_KEYS as $key) {
                $input[$key] = $request->boolean($key);
            }

            $input['hero_image'] = $current['hero_image'];

            if ($request->hasFile('hero_image') && $request->file('hero_image')->isValid()) {
                $input['hero_image'] = $this->storeImage($request->file('hero_image'), $business_id);
                $this->deleteImage($current['hero_image']);
            } elseif ($request->boolean('remove_hero_image')) {
                $this->deleteImage($current['hero_image']);
                $input['hero_image'] = '';
            }

            StorefrontSetting::saveFor($business_id, $input);

            $output = ['success' => 1, 'msg' => 'Les réglages de la boutique ont été enregistrés.'];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return redirect()->route('ecom.customizer.index')->with('status', $output);
    }

    public function reset(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');

        try {
            $row = StorefrontSetting::where('business_id', $business_id)->first();

            if ($row) {
                $this->deleteImage((string) data_get($row->settings, 'hero_image', ''));
                $row->delete(); // model delete, so the cache is cleared too
            }

            $output = ['success' => 1, 'msg' => 'La boutique a retrouvé son apparence par défaut.'];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return redirect()->route('ecom.customizer.index')->with('status', $output);
    }

    /** Same permission that shows the "Vente en ligne" menu. */
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()->can('ecommerce'), 403, 'Unauthorized action.');
    }

    protected function storeImage(UploadedFile $file, $business_id): string
    {
        $dir = public_path(self::IMAGE_DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Extension comes from the file content, not from the client-supplied name
        $name = $business_id.'_'.Str::random(12).'.'.$file->guessExtension();
        $file->move($dir, $name);

        return $name;
    }

    protected function deleteImage(?string $file_name): void
    {
        if (! $file_name || ! preg_match(self::IMAGE_PATTERN, $file_name)) {
            return;
        }

        $path = public_path(self::IMAGE_DIR.'/'.$file_name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
