<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Business;
use App\Category;
use App\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Ecommerce\Entities\StorefrontBanner;
use Modules\Ecommerce\Utils\CategoryTree;
use Modules\Ecommerce\Utils\StorefrontBannerRules as Rules;

/**
 * Admin screen where a business uploads the pictures of its storefront:
 * the big carousel and the offer tiles, each optionally linked to a product,
 * a category or a web address.
 */
class StorefrontBannerController extends Controller
{
    private const IMAGE_DIR = 'uploads/storefront/banners';

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $business = Business::findOrFail($business_id);

        $banners = StorefrontBanner::where('business_id', $business_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $slides = $banners->where('type', 'slide')->values();
        $promos = $banners->where('type', 'promo')->values();

        // Names of the linked products, in one query
        $product_labels = [];
        $product_ids = $banners->where('link_type', 'product')->pluck('product_id')->filter()->unique()->all();
        if ($product_ids) {
            $linked = Product::where('business_id', $business_id)->whereIn('id', $product_ids)->get(['id', 'name', 'sku']);
            foreach ($linked as $product) {
                $product_labels[$product->id] = $product->name.' ('.$product->sku.')';
            }
        }

        $categories = Category::where('business_id', $business_id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);
        $category_options = CategoryTree::flatLabels($categories->toArray());

        $store_url = $business->online_store_subdomain
            ? route('ecom.dev.index', $business->online_store_subdomain)
            : null;

        $tab = session('tab');
        if (! Rules::isType($tab)) {
            $tab = Rules::isType(old('type')) ? old('type') : 'slide';
        }

        $limits = Rules::MAX;
        $min_widths = Rules::MIN_WIDTH;
        $link_types = Rules::LINK_TYPES;
        $image_url = asset(self::IMAGE_DIR);

        return view('ecommerce::customizer.banners', compact(
            'business',
            'slides',
            'promos',
            'product_labels',
            'category_options',
            'store_url',
            'tab',
            'limits',
            'min_widths',
            'link_types',
            'image_url'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');

        $request->validate(['type' => ['required', Rule::in(array_keys(Rules::TYPES))]]);
        $type = $request->input('type');

        $request->validate(
            $this->rules($business_id, $type, true),
            $this->messages($type),
            $this->attributes()
        );

        $existing = StorefrontBanner::where('business_id', $business_id)->where('type', $type)->count();
        if ($existing >= Rules::MAX[$type]) {
            return $this->back($type, [
                'success' => 0,
                'msg'     => 'Limite atteinte : '.Rules::MAX[$type].' images maximum. Supprimez-en une avant d\'en ajouter.',
            ]);
        }

        $file_name = null;

        try {
            $file_name = $this->storeImage($request->file('image'), $business_id);

            $next_order = (int) StorefrontBanner::where('business_id', $business_id)->where('type', $type)->max('sort_order');

            StorefrontBanner::create(array_merge(
                [
                    'business_id' => $business_id,
                    'type'        => $type,
                    'image'       => $file_name,
                    'title'       => Rules::cleanTitle($request->input('title')) ?: null,
                    'sort_order'  => $existing ? $next_order + 1 : 0,
                    'is_active'   => $request->boolean('is_active'),
                ],
                $this->linkFields($request)
            ));

            $output = ['success' => 1, 'msg' => 'Image ajoutée.'];
        } catch (\Exception $e) {
            $this->deleteImage($file_name);
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $this->back($type, $output);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $banner = StorefrontBanner::where('business_id', $business_id)->findOrFail($id);

        $request->validate(
            $this->rules($business_id, $banner->type, false),
            $this->messages($banner->type),
            $this->attributes()
        );

        $new_file = null;
        $old_file = $banner->image;

        try {
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                $new_file = $this->storeImage($request->file('image'), $business_id);
                $banner->image = $new_file;
            }

            $banner->title = Rules::cleanTitle($request->input('title')) ?: null;
            $banner->is_active = $request->boolean('is_active');
            $banner->fill($this->linkFields($request));
            $banner->save();

            if ($new_file) {
                $this->deleteImage($old_file);
            }

            $output = ['success' => 1, 'msg' => 'Image mise à jour.'];
        } catch (\Exception $e) {
            $this->deleteImage($new_file);
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $this->back($banner->type, $output);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $banner = StorefrontBanner::where('business_id', $business_id)->findOrFail($id);
        $type = $banner->type;

        try {
            $file_name = $banner->image;
            $banner->delete();
            $this->deleteImage($file_name);

            $output = ['success' => 1, 'msg' => 'Image supprimée.'];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $this->back($type, $output);
    }

    public function toggle(Request $request, $id)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $banner = StorefrontBanner::where('business_id', $business_id)->findOrFail($id);

        $banner->is_active = ! $banner->is_active;
        $banner->save();

        return $this->back($banner->type, [
            'success' => 1,
            'msg'     => $banner->is_active ? 'Image affichée sur la boutique.' : 'Image masquée de la boutique.',
        ]);
    }

    public function move(Request $request, $id)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $banner = StorefrontBanner::where('business_id', $business_id)->findOrFail($id);

        $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        try {
            DB::transaction(function () use ($business_id, $banner, $request) {
                $ids = StorefrontBanner::where('business_id', $business_id)
                    ->where('type', $banner->type)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();

                // Renumber 0..n-1 so ties and gaps can never block a move
                foreach (Rules::reorder($ids, (int) $banner->id, $request->input('direction')) as $position => $banner_id) {
                    StorefrontBanner::where('id', $banner_id)->update(['sort_order' => $position]);
                }
            });

            $output = ['success' => 1, 'msg' => 'Ordre mis à jour.'];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $this->back($banner->type, $output);
    }

    /** Select2 source: products of the business that are on sale in the online store. */
    public function products(Request $request)
    {
        $this->authorizeAccess();

        $business_id = $request->session()->get('user.business_id');
        $term = $request->input('q', '');
        $term = is_string($term) ? trim($term) : '';

        $query = Product::where('business_id', $business_id)
            ->where('online_store_enabled', true)
            ->where('not_for_selling', 0);

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)->orWhere('sku', 'like', $like);
            });
        }

        $results = $query->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'sku'])
            ->map(fn ($p) => ['id' => $p->id, 'text' => $p->name.' ('.$p->sku.')'])
            ->values();

        return response()->json(['results' => $results]);
    }

    /** Same permission that shows the "Vente en ligne" menu. */
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()->can('ecommerce'), 403, 'Unauthorized action.');
    }

    protected function back(string $type, array $output)
    {
        return redirect()->route('ecom.customizer.banners.index')
            ->with('status', $output)
            ->with('tab', $type);
    }

    protected function rules($business_id, string $type, bool $image_required): array
    {
        return [
            'image' => [
                $image_required ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:3072',
                Rule::dimensions()->minWidth(Rules::MIN_WIDTH[$type]),
            ],
            'title'     => ['nullable', 'string', 'max:'.Rules::TITLE_MAX],
            'link_type' => ['required', Rule::in(array_keys(Rules::LINK_TYPES))],
            // Only the field that matches the chosen link type is validated
            'product_id' => [
                'exclude_unless:link_type,product',
                'required',
                'integer',
                Rule::exists('products', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('online_store_enabled', 1)
                        ->where('not_for_selling', 0);
                }),
            ],
            'category_id' => [
                'exclude_unless:link_type,category',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('category_type', 'product')
                        ->whereNull('deleted_at');
                }),
            ],
            'url' => ['exclude_unless:link_type,url', 'required', 'url', 'starts_with:http://,https://', 'max:255'],
        ];
    }

    protected function messages(string $type): array
    {
        return [
            'image.required'    => 'Choisissez une image.',
            'image.image'       => 'Le fichier doit être une image.',
            'image.mimes'       => 'Formats acceptés : JPG, PNG ou WebP.',
            'image.max'         => 'Image trop lourde : 3 Mo maximum.',
            'image.uploaded'    => 'Le téléversement a échoué (fichier trop volumineux pour le serveur ?).',
            'image.dimensions'  => 'Image trop petite : largeur minimale '.Rules::MIN_WIDTH[$type].' px.',
            'product_id.required' => 'Choisissez le produit vers lequel pointe cette image.',
            'product_id.exists'   => 'Ce produit n\'est pas disponible dans la boutique en ligne.',
            'category_id.required' => 'Choisissez une catégorie.',
            'category_id.exists'   => 'Catégorie introuvable.',
            'url.required'      => 'Saisissez l\'adresse web du lien.',
            'url.url'           => 'L\'adresse web n\'est pas valide.',
            'url.starts_with'   => 'L\'adresse doit commencer par http:// ou https://.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'image'       => 'image',
            'title'       => 'titre',
            'link_type'   => 'type de lien',
            'product_id'  => 'produit',
            'category_id' => 'catégorie',
            'url'         => 'adresse web',
        ];
    }

    /** @return array{link_type: string, product_id: ?int, category_id: ?int, url: ?string} */
    protected function linkFields(Request $request): array
    {
        return Rules::normalizeLink($request->only(['link_type', 'product_id', 'category_id', 'url']));
    }

    protected function storeImage(UploadedFile $file, $business_id): string
    {
        $dir = public_path(self::IMAGE_DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Extension comes from the file content, not from the client-supplied name
        $name = $business_id.'_'.Str::random(16).'.'.$file->guessExtension();
        $file->move($dir, $name);

        return $name;
    }

    protected function deleteImage(?string $file_name): void
    {
        $file_name = Rules::safeImageName($file_name);
        if ($file_name === '') {
            return;
        }

        $path = public_path(self::IMAGE_DIR.'/'.$file_name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
