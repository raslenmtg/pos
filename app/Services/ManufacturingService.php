<?php

namespace App\Services;

use App\MfgWorkOrder;
use App\BusinessLocation;
use App\Transaction;
use App\TransactionSellLine;
use App\TransactionSellLinesPurchaseLines;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Variation;
use Illuminate\Support\Facades\DB;

class ManufacturingService
{
    protected $productUtil;

    protected $transactionUtil;

    public function __construct(ProductUtil $productUtil, TransactionUtil $transactionUtil)
    {
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
    }

    public function completeWorkOrder(MfgWorkOrder $workOrder, $user_id, $accounting_method)
    {
        try {
            DB::beginTransaction();

            // Re-fetch and lock the work order inside the transaction. The
            // controller's pre-transaction status check cannot prevent two
            // concurrent requests from completing the same draft order.
            $workOrder = MfgWorkOrder::where('business_id', $workOrder->business_id)
                ->lockForUpdate()
                ->findOrFail($workOrder->id);

            if ($workOrder->status !== 'draft') {
                DB::rollBack();

                return [
                    'success' => 0,
                    'msg' => __('manufacture.only_draft_can_be_completed'),
                ];
            }

            $workOrder->load(['recipe.finishedVariation', 'ingredients']);

            $location_is_valid = BusinessLocation::where('business_id', $workOrder->business_id)
                ->where('id', $workOrder->location_id)
                ->exists();

            if (! $location_is_valid || empty($workOrder->recipe) || empty($workOrder->recipe->finishedVariation)) {
                DB::rollBack();

                return [
                    'success' => 0,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            // Aggregate duplicate recipe rows and lock every ingredient and
            // finished-product variation in a single stable order. Including the
            // output variation avoids acquiring it later out of order when stock
            // is increased below.
            $required_by_variation = [];
            foreach ($workOrder->ingredients as $ingredient) {
                $variation_id = (int) $ingredient->variation_id;
                if (! isset($required_by_variation[$variation_id])) {
                    $required_by_variation[$variation_id] = [
                        'product_id' => (int) $ingredient->product_id,
                        'quantity' => 0,
                    ];
                } elseif ($required_by_variation[$variation_id]['product_id'] !== (int) $ingredient->product_id) {
                    DB::rollBack();

                    return [
                        'success' => 0,
                        'msg' => __('messages.something_went_wrong'),
                    ];
                }

                $required_by_variation[$variation_id]['quantity'] += (float) $ingredient->required_quantity;
            }

            $finished_variation = $workOrder->recipe->finishedVariation;
            $all_variation_ids = array_unique(array_merge(
                array_keys($required_by_variation),
                [(int) $finished_variation->id]
            ));
            sort($all_variation_ids, SORT_NUMERIC);

            $locked_variations = Variation::whereIn('id', $all_variation_ids)
                ->whereHas('product', function ($query) use ($workOrder) {
                    $query->where('business_id', $workOrder->business_id);
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($locked_variations->count() !== count($all_variation_ids)) {
                DB::rollBack();

                return [
                    'success' => 0,
                    'msg' => __('manufacture.insufficient_ingredient_stock'),
                ];
            }

            $locked_finished_variation = $locked_variations->get($finished_variation->id);
            if ((int) $locked_finished_variation->product_id !== (int) $workOrder->recipe->finished_product_id) {
                DB::rollBack();

                return [
                    'success' => 0,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            foreach ($required_by_variation as $variation_id => $required) {
                $locked_variation = $locked_variations->get($variation_id);
                if ((int) $locked_variation->product_id !== $required['product_id']) {
                    DB::rollBack();

                    return [
                        'success' => 0,
                        'msg' => __('messages.something_went_wrong'),
                    ];
                }

                $product_details = $this->productUtil->getDetailsFromVariation(
                    $variation_id,
                    $workOrder->business_id,
                    $workOrder->location_id
                );

                if (empty($product_details) || (float) $product_details->qty_available < $required['quantity']) {
                    DB::rollBack();

                    return [
                        'success' => 0,
                        'msg' => __('manufacture.insufficient_ingredient_stock'),
                    ];
                }
            }

            $consumption = Transaction::create([
                'business_id' => $workOrder->business_id,
                'location_id' => $workOrder->location_id,
                'type' => 'production_sell',
                'status' => 'final',
                'payment_status' => 'paid',
                'contact_id' => null,
                'ref_no' => null,
                'transaction_date' => now(),
                'total_before_tax' => 0,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => 0,
                'additional_notes' => 'Work order consumption: ' . $workOrder->ref_no,
                'created_by' => $user_id,
            ]);
            $consumption->update([
                'ref_no' => $this->generateProductionRef('MFG-CNS', $consumption->id),
            ]);

            $sell_lines = [];
            foreach ($workOrder->ingredients as $ingredient) {
                $variation = $locked_variations->get($ingredient->variation_id);
                $unit_price = ! empty($variation->dpp_inc_tax) ? (float) $variation->dpp_inc_tax : 0;
                $sell_lines[] = new TransactionSellLine([
                    'product_id' => $ingredient->product_id,
                    'variation_id' => $ingredient->variation_id,
                    'quantity' => $ingredient->required_quantity,
                    'unit_price_before_discount' => $unit_price,
                    'unit_price' => $unit_price,
                    'unit_price_inc_tax' => $unit_price,
                    'item_tax' => 0,
                    'tax_id' => null,
                ]);

                $this->productUtil->decreaseProductQuantity(
                    $ingredient->product_id,
                    $ingredient->variation_id,
                    $workOrder->location_id,
                    $ingredient->required_quantity
                );
            }
            $consumption->sell_lines()->saveMany($sell_lines);

            $business = [
                'id' => $workOrder->business_id,
                'accounting_method' => $accounting_method ?: 'fifo',
                'location_id' => $workOrder->location_id,
                'pos_settings' => [],
            ];
            $this->transactionUtil->mapPurchaseSell($business, $consumption->sell_lines, 'production_purchase');

            $sell_line_ids = $consumption->sell_lines->pluck('id')->all();
            $mapped_costs = TransactionSellLinesPurchaseLines::leftJoin(
                'purchase_lines as pl',
                'transaction_sell_lines_purchase_lines.purchase_line_id',
                '=',
                'pl.id'
            )
                ->leftJoin(
                    'stock_surplus_layers as ssl',
                    'transaction_sell_lines_purchase_lines.source_stock_surplus_layer_id',
                    '=',
                    'ssl.id'
                )
                ->leftJoin(
                    'transaction_sell_lines as tsl',
                    'transaction_sell_lines_purchase_lines.sell_line_id',
                    '=',
                    'tsl.id'
                )
                ->leftJoin('variations as v', 'tsl.variation_id', '=', 'v.id')
                ->whereIn('transaction_sell_lines_purchase_lines.sell_line_id', $sell_line_ids)
                ->groupBy('transaction_sell_lines_purchase_lines.sell_line_id')
                ->select(
                    'transaction_sell_lines_purchase_lines.sell_line_id',
                    DB::raw('SUM(CASE WHEN transaction_sell_lines_purchase_lines.purchase_line_id > 0 OR transaction_sell_lines_purchase_lines.source_stock_surplus_layer_id IS NOT NULL THEN transaction_sell_lines_purchase_lines.quantity ELSE 0 END) as mapped_quantity'),
                    DB::raw('SUM(CASE WHEN transaction_sell_lines_purchase_lines.purchase_line_id > 0 THEN transaction_sell_lines_purchase_lines.quantity * pl.purchase_price_inc_tax WHEN transaction_sell_lines_purchase_lines.source_stock_surplus_layer_id IS NOT NULL THEN transaction_sell_lines_purchase_lines.quantity * COALESCE(NULLIF(ssl.unit_price, 0), v.dpp_inc_tax) ELSE 0 END) as mapped_cost')
                )
                ->get()
                ->keyBy('sell_line_id');

            // Cost the mapped quantity at its actual purchase cost and any
            // unallocated/oversold remainder at the line's captured unit cost.
            $ingredient_cost = 0;
            foreach ($consumption->sell_lines as $line) {
                $mapped = $mapped_costs->get($line->id);
                $mapped_quantity = empty($mapped) ? 0 : (float) $mapped->mapped_quantity;
                $mapped_cost = empty($mapped) ? 0 : (float) $mapped->mapped_cost;
                $unmapped_quantity = max(0, (float) $line->quantity - $mapped_quantity);

                $ingredient_cost += $mapped_cost
                    + ($unmapped_quantity * (float) $line->unit_price_inc_tax);
            }

            $overhead = (float) $workOrder->overhead_cost;
            $wastage = (float) $workOrder->wastage_cost;
            $total_cost = $ingredient_cost + $overhead + $wastage;
            $produced_qty = (float) $workOrder->planned_output_qty;
            $unit_cost = $produced_qty > 0 ? ($total_cost / $produced_qty) : 0;

            $production = Transaction::create([
                'business_id' => $workOrder->business_id,
                'location_id' => $workOrder->location_id,
                'type' => 'production_purchase',
                'status' => 'received',
                'payment_status' => 'paid',
                'contact_id' => null,
                'ref_no' => null,
                'transaction_date' => now(),
                'total_before_tax' => $total_cost,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total_cost,
                'additional_notes' => 'Work order production: ' . $workOrder->ref_no,
                'created_by' => $user_id,
            ]);
            $production->update([
                'ref_no' => $this->generateProductionRef('MFG-PRD', $production->id),
            ]);

            $finished_variation = $locked_finished_variation;

            $production->purchase_lines()->create([
                'product_id' => $finished_variation->product_id,
                'variation_id' => $finished_variation->id,
                'quantity' => $produced_qty,
                'purchase_price' => $unit_cost,
                'purchase_price_inc_tax' => $unit_cost,
                'item_tax' => 0,
                'tax_id' => null,
            ]);

            $this->productUtil->updateProductQuantity(
                $workOrder->location_id,
                $finished_variation->product_id,
                $finished_variation->id,
                $produced_qty,
                0,
                null,
                false
            );

            foreach ($workOrder->ingredients as $ingredient) {
                $ingredient->consumed_quantity = $ingredient->required_quantity;
                $ingredient->save();
            }

            $workOrder->update([
                'status' => 'completed',
                'completed_at' => now(),
                'completed_by' => $user_id,
                'produced_output_qty' => $produced_qty,
                'total_ingredient_cost' => $ingredient_cost,
                'total_cost' => $total_cost,
                'consumption_transaction_id' => $consumption->id,
                'production_transaction_id' => $production->id,
            ]);

            DB::commit();

            return [
                'success' => 1,
                'msg' => __('manufacture.work_order_completed_successfully'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            return [
                'success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }

    private function generateProductionRef($prefix, $transaction_id)
    {
        // The transaction ID is unique, unlike a count()+1 sequence under concurrency.
        return $prefix . '-' . now()->format('Ymd') . '-' . str_pad((string) $transaction_id, 4, '0', STR_PAD_LEFT);
    }
}

