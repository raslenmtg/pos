<?php

namespace Modules\Ecommerce\Utils;

use App\Brands;
use App\Category;
use App\Product;
use App\Variation;

/**
 * Queries behind the public storefront: which products are visible, the
 * category menu, the brand filter and the cart summary shown in the header.
 */
class StorefrontCatalog
{
    private const MAX_BRANDS = 40;

    public static function cartKey($business_id): string
    {
        return 'ecom_cart_'.$business_id;
    }

    /** Products a visitor may see. */
    public static function baseProducts($business_id)
    {
        return Product::where('business_id', $business_id)
            ->where('online_store_enabled', true)
            ->where('not_for_selling', 0);
    }

    /**
     * Apply the visitor's filters (search text, category / sub-category, brand).
     * $filters keys: q (string), category, sub, brand (int|null).
     */
    public static function applyFilters($query, array $filters, bool $with_brand = true)
    {
        $q = (string) ($filters['q'] ?? '');
        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                   ->orWhere('sku', 'like', "%{$q}%");
            });
        }

        if (! empty($filters['sub'])) {
            $query->where('sub_category_id', (int) $filters['sub']);
        } elseif (! empty($filters['category'])) {
            $query->where('category_id', (int) $filters['category']);
        }

        if ($with_brand && ! empty($filters['brand'])) {
            $query->where('brand_id', (int) $filters['brand']);
        }

        return $query;
    }

    /** Category menu tree (see CategoryTree::build). Two light queries, no caching on purpose. */
    public static function menu($business_id): array
    {
        $categories = Category::where('business_id', $business_id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        if ($categories->isEmpty()) {
            return [];
        }

        $counts = self::baseProducts($business_id)
            ->selectRaw('category_id, sub_category_id, COUNT(*) as total')
            ->groupBy('category_id', 'sub_category_id')
            ->get();

        return CategoryTree::build($categories->toArray(), $counts->toArray());
    }

    /**
     * Brands that have products inside the current search / category, with their
     * product counts. The brand filter itself is ignored so the visitor can
     * switch from one brand to another.
     *
     * @return array<int, array{id:int, name:string, count:int}>
     */
    public static function brandsFor($business_id, array $filters): array
    {
        $query = self::baseProducts($business_id)->whereNotNull('brand_id');
        self::applyFilters($query, $filters, false);

        $counts = $query->selectRaw('brand_id, COUNT(*) as total')
            ->groupBy('brand_id')
            ->pluck('total', 'brand_id');

        if ($counts->isEmpty()) {
            return [];
        }

        // Brands is soft-deleting: removed brands simply have no name here
        $names = Brands::where('business_id', $business_id)
            ->whereIn('id', $counts->keys()->all())
            ->pluck('name', 'id');

        $brands = [];
        foreach ($counts as $id => $total) {
            if (isset($names[$id])) {
                $brands[] = ['id' => (int) $id, 'name' => (string) $names[$id], 'count' => (int) $total];
            }
        }

        usort($brands, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return array_slice($brands, 0, self::MAX_BRANDS);
    }

    /**
     * Item count and total of the session cart, priced from the database.
     *
     * @return array{count:int, total:float}
     */
    public static function cartSummary($business_id, array $cart): array
    {
        $ids = array_values(array_unique(array_filter(array_column($cart, 'variation_id'))));

        if (! $ids) {
            return ['count' => 0, 'total' => 0.0];
        }

        $prices = Variation::whereIn('id', $ids)->pluck('sell_price_inc_tax', 'id')->all();

        return self::summarizeCart($cart, $prices);
    }

    /**
     * Pure part of cartSummary. Lines whose variation no longer exists are
     * ignored, exactly like the cart page does.
     *
     * @param  array  $cart    session cart: key => [variation_id, quantity]
     * @param  array  $prices  variation id => unit price
     * @return array{count:int, total:float}
     */
    public static function summarizeCart(array $cart, array $prices): array
    {
        $count = 0;
        $total = 0.0;

        foreach ($cart as $item) {
            $id = $item['variation_id'] ?? null;
            $qty = max(0, (int) ($item['quantity'] ?? 0));

            if ($id === null || ! isset($prices[$id])) {
                continue;
            }

            $count += $qty;
            $total += (float) $prices[$id] * $qty;
        }

        return ['count' => $count, 'total' => round($total, 4)];
    }
}
