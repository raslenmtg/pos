<?php

namespace App\Utils;

use App\Exceptions\PurchaseSellMismatch;
use App\Inventory;
use App\PurchaseLine;
use App\Transaction;
use App\Variation;
use App\VariationLocationDetails;
use Carbon\Carbon;

/**
 * Inventory (Inventaire) surplus handling.
 *
 * Sales are allocated from purchase lines (TransactionUtil::mapPurchaseSell), not from
 * variation_location_details.qty_available. A surplus found during an inventory raises
 * qty_available through its stock adjustment line, but a stock adjustment never creates a
 * purchase line, so the extra units could be seen by the POS screen yet not sold
 * ("Incompatibilité entre la quantité vendue et la quantité achetée").
 *
 * For every surplus this class creates an opening_stock transaction (a "lot") with one
 * purchase line per product, linked to the inventory through transactions.inventory_id.
 * Stock quantities are NOT touched here: the stock adjustment already increased them.
 */
class InventorySurplusUtil
{
    /**
     * Transaction types mapPurchaseSell() reads purchase lines from.
     */
    const ALLOCATABLE_TYPES = ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'];

    /**
     * Create the lot backing the surplus lines of an inventory.
     *
     * @param  array|\Illuminate\Support\Collection  $lines  Each: product_id, variation_id, quantity (> 0), unit_price
     * @param  int|null  $user_id
     * @return \App\Transaction|null
     */
    public function createLot(Inventory $inventory, $lines, $user_id = null)
    {
        $lines = collect($lines)
            ->map(function ($line) {
                return [
                    'product_id' => (int) $line['product_id'],
                    'variation_id' => (int) $line['variation_id'],
                    'quantity' => round((float) $line['quantity'], 4),
                    'unit_price' => (float) ($line['unit_price'] ?? 0),
                ];
            })
            ->filter(function ($line) {
                return $line['quantity'] > 0;
            })
            ->values();

        if ($lines->isEmpty()) {
            return null;
        }

        // unit_price comes from the last purchase price; fall back to the variation's default cost
        // so the lot never carries a zero cost when a cost is known.
        $fallback_prices = Variation::whereIn('id', $lines->pluck('variation_id')->unique()->all())
            ->pluck('dpp_inc_tax', 'id');

        $purchase_lines = [];
        $total = 0;
        foreach ($lines as $line) {
            $price = $line['unit_price'] > 0
                ? $line['unit_price']
                : (float) ($fallback_prices[$line['variation_id']] ?? 0);

            $purchase_lines[] = [
                'product_id' => $line['product_id'],
                'variation_id' => $line['variation_id'],
                'quantity' => $line['quantity'],
                'item_tax' => 0,
                'tax_id' => null,
                'pp_without_discount' => $price,
                'purchase_price' => $price,
                'purchase_price_inc_tax' => $price,
            ];
            $total += $price * $line['quantity'];
        }
        $total = round($total, 4);

        $transaction = Transaction::create([
            'type' => 'opening_stock',
            'status' => 'received',
            'business_id' => $inventory->business_id,
            'location_id' => $inventory->location_id,
            'inventory_id' => $inventory->id,
            'ref_no' => $inventory->ref_no,
            'transaction_date' => Carbon::parse($inventory->inventory_date)->format('Y-m-d H:i:s'),
            'total_before_tax' => $total,
            'final_total' => $total,
            'payment_status' => 'paid',
            'additional_notes' => trans('inventaire.surplus_lot_note', ['ref' => $inventory->ref_no]),
            'created_by' => $user_id ?: $inventory->created_by,
        ]);
        $transaction->purchase_lines()->createMany($purchase_lines);

        return $transaction;
    }

    /**
     * Delete the lots created for an inventory.
     *
     * Refuses when any unit of a lot was already sold, adjusted, returned or used in production,
     * because deleting it would break the purchase/sell mapping.
     *
     * @param  int|null  $inventory_id
     * @return void
     *
     * @throws \App\Exceptions\PurchaseSellMismatch
     */
    public function deleteLots($inventory_id)
    {
        if (empty($inventory_id)) {
            return;
        }

        $lots = Transaction::where('type', 'opening_stock')
            ->where('inventory_id', $inventory_id)
            ->with('purchase_lines.product')
            ->lockForUpdate()
            ->get();

        if ($lots->isEmpty()) {
            return;
        }

        foreach ($lots as $lot) {
            foreach ($lot->purchase_lines as $purchase_line) {
                $used = (float) $purchase_line->quantity_sold
                    + (float) $purchase_line->quantity_adjusted
                    + (float) $purchase_line->quantity_returned
                    + (float) $purchase_line->mfg_quantity_used;

                if ($used > 0) {
                    throw new PurchaseSellMismatch(trans('inventaire.surplus_lot_used', [
                        'product' => optional($purchase_line->product)->name,
                        'quantity' => rtrim(rtrim(number_format($used, 4, '.', ''), '0'), '.'),
                    ]));
                }
            }
        }

        foreach ($lots as $lot) {
            $lot->purchase_lines()->delete();
            $lot->delete();
        }
    }

    /**
     * Quantity sales can really allocate for a variation at a location.
     * Mirrors the purchase line selection of TransactionUtil::mapPurchaseSell().
     *
     * @param  int  $business_id
     * @param  int  $location_id
     * @param  int  $variation_id
     * @return float
     */
    public function allocatableQuantity($business_id, $location_id, $variation_id)
    {
        $used = 'purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned + purchase_lines.mfg_quantity_used';

        $row = PurchaseLine::join('transactions as t', 't.id', '=', 'purchase_lines.transaction_id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->whereIn('t.type', self::ALLOCATABLE_TYPES)
            ->where('t.status', 'received')
            ->where('purchase_lines.variation_id', $variation_id)
            ->whereRaw("($used) < purchase_lines.quantity")
            ->selectRaw("SUM(purchase_lines.quantity - ($used)) as available")
            ->first();

        return round((float) ($row->available ?? 0), 4);
    }

    /**
     * Quantity shown as in stock (variation_location_details) for a variation at a location.
     *
     * @param  int  $location_id
     * @param  int  $variation_id
     * @return float
     */
    public function stockQuantity($location_id, $variation_id)
    {
        return round((float) (VariationLocationDetails::where('variation_id', $variation_id)
            ->where('location_id', $location_id)
            ->value('qty_available') ?? 0), 4);
    }

    /**
     * Units in stock that no purchase line can supply (what makes a sale fail).
     *
     * @param  int  $business_id
     * @param  int  $location_id
     * @param  int  $variation_id
     * @return float
     */
    public function untrackedQuantity($business_id, $location_id, $variation_id)
    {
        return max(0, round(
            $this->stockQuantity($location_id, $variation_id)
            - $this->allocatableQuantity($business_id, $location_id, $variation_id),
            4
        ));
    }
}
