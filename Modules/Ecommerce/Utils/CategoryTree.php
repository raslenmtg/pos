<?php

namespace Modules\Ecommerce\Utils;

/**
 * Framework-free helpers for the storefront category menu.
 *
 * UltimatePOS stores categories in one table: parent_id = 0 for a main
 * category, parent_id = <main category id> for a sub-category. A product has
 * category_id (main) and sub_category_id (sub).
 */
class CategoryTree
{
    /**
     * Build the menu tree, keeping only categories that have at least one
     * product in the online store. Input order is kept (the query sorts by name).
     *
     * @param  array  $categories  rows with id, name, parent_id
     * @param  array  $count_rows  rows with category_id, sub_category_id, total
     *                             (grouped counts of online products)
     * @return array<int, array{id:int, name:string, count:int, children:array}>
     */
    public static function build(array $categories, array $count_rows): array
    {
        $by_category = [];
        $by_sub = [];

        foreach ($count_rows as $row) {
            $total = (int) ($row['total'] ?? 0);

            if (! empty($row['category_id'])) {
                $key = (int) $row['category_id'];
                $by_category[$key] = ($by_category[$key] ?? 0) + $total;
            }
            if (! empty($row['sub_category_id'])) {
                $key = (int) $row['sub_category_id'];
                $by_sub[$key] = ($by_sub[$key] ?? 0) + $total;
            }
        }

        $children = [];
        foreach ($categories as $category) {
            $parent = (int) ($category['parent_id'] ?? 0);
            $count = $by_sub[(int) $category['id']] ?? 0;

            if ($parent !== 0 && $count > 0) {
                $children[$parent][] = [
                    'id'    => (int) $category['id'],
                    'name'  => (string) $category['name'],
                    'count' => $count,
                ];
            }
        }

        $tree = [];
        foreach ($categories as $category) {
            if ((int) ($category['parent_id'] ?? 0) !== 0) {
                continue;
            }

            $id = (int) $category['id'];
            $kids = $children[$id] ?? [];
            $count = $by_category[$id] ?? 0;

            // Products filed only under a sub-category still make the parent visible
            if ($count === 0 && $kids) {
                $count = array_sum(array_column($kids, 'count'));
            }
            if ($count === 0) {
                continue;
            }

            $tree[] = [
                'id'       => $id,
                'name'     => (string) $category['name'],
                'count'    => $count,
                'children' => $kids,
            ];
        }

        return $tree;
    }

    /**
     * Find the active main category / sub-category in the tree.
     * A sub-category id wins over the category id and also tells us its parent.
     *
     * @return array{category: ?array, sub: ?array}
     */
    public static function locate(array $tree, ?int $category_id, ?int $sub_id): array
    {
        if ($sub_id) {
            foreach ($tree as $node) {
                foreach ($node['children'] as $child) {
                    if ($child['id'] === $sub_id) {
                        return ['category' => $node, 'sub' => $child];
                    }
                }
            }

            return ['category' => null, 'sub' => null];
        }

        if ($category_id) {
            foreach ($tree as $node) {
                if ($node['id'] === $category_id) {
                    return ['category' => $node, 'sub' => null];
                }
            }
        }

        return ['category' => null, 'sub' => null];
    }

    /**
     * id => label for a <select>: "Informatique", "Informatique › Imprimantes" ...
     * Main categories come first in their own order, each followed by its subs.
     *
     * @return array<int, string>
     */
    public static function flatLabels(array $categories): array
    {
        $subs = [];
        foreach ($categories as $category) {
            $parent = (int) ($category['parent_id'] ?? 0);
            if ($parent !== 0) {
                $subs[$parent][] = $category;
            }
        }

        $labels = [];
        foreach ($categories as $category) {
            if ((int) ($category['parent_id'] ?? 0) !== 0) {
                continue;
            }

            $id = (int) $category['id'];
            $labels[$id] = (string) $category['name'];

            foreach ($subs[$id] ?? [] as $sub) {
                $labels[(int) $sub['id']] = $category['name'].' › '.$sub['name'];
            }
        }

        return $labels;
    }
}
