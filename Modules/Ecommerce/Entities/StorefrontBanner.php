<?php

namespace Modules\Ecommerce\Entities;

use App\Category;
use App\Product;
use Illuminate\Database\Eloquent\Model;
use Modules\Ecommerce\Utils\StorefrontBannerRules;

/**
 * A picture uploaded by the business for its storefront:
 *  - type "slide": big carousel image at the top of the home page
 *  - type "promo": offer tile shown under the carousel
 * Either can link to a product, a category or any web address.
 */
class StorefrontBanner extends Model
{
    protected $table = 'ecommerce_storefront_banners';

    protected $guarded = ['id'];

    protected $casts = [
        'is_active'   => 'boolean',
        'product_id'  => 'integer',
        'category_id' => 'integer',
        'sort_order'  => 'integer',
    ];

    /**
     * Active banners for the public storefront, with ready-to-use links.
     * A link whose target no longer exists (product removed, hidden from the
     * online store, ...) is dropped: the picture stays, it just is not clickable.
     *
     * @return array{slides: array, promos: array}  items: image, title, href (?string)
     */
    public static function forStore($business_id, string $subdomain): array
    {
        $rows = static::where('business_id', $business_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $result = ['slides' => [], 'promos' => []];

        if ($rows->isEmpty()) {
            return $result;
        }

        $product_ids = $rows->where('link_type', 'product')->pluck('product_id')->filter()->unique()->all();
        $category_ids = $rows->where('link_type', 'category')->pluck('category_id')->filter()->unique()->all();

        $valid_products = $product_ids
            ? Product::where('business_id', $business_id)
                ->where('online_store_enabled', true)
                ->where('not_for_selling', 0)
                ->whereIn('id', $product_ids)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $category_parents = $category_ids
            ? Category::where('business_id', $business_id)
                ->where('category_type', 'product')
                ->whereIn('id', $category_ids)
                ->pluck('parent_id', 'id')
                ->all()
            : [];

        foreach ($rows as $row) {
            $image = StorefrontBannerRules::safeImageName($row->image);
            if ($image === '' || ! StorefrontBannerRules::isType($row->type)) {
                continue;
            }

            $href = null;

            if ($row->link_type === 'product' && in_array((int) $row->product_id, $valid_products, true)) {
                $href = route('ecom.dev.show', [$subdomain, (int) $row->product_id]);
            } elseif ($row->link_type === 'category' && array_key_exists((int) $row->category_id, $category_parents)) {
                // A sub-category link filters on the sub-category, a main one on the category
                $param = (int) $category_parents[(int) $row->category_id] !== 0 ? 'sub' : 'category';
                $href = route('ecom.dev.index', [
                    'subdomain' => $subdomain,
                    $param      => (int) $row->category_id,
                ]);
            } elseif ($row->link_type === 'url') {
                $url = StorefrontBannerRules::safeUrl($row->url);
                $href = $url !== '' ? $url : null;
            }

            $item = [
                'image' => $image,
                'title' => StorefrontBannerRules::cleanTitle($row->title),
                'href'  => $href,
            ];

            $result[$row->type === 'slide' ? 'slides' : 'promos'][] = $item;
        }

        return $result;
    }
}
