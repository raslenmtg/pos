<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_surplus_layers', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Deliberately no FK to stock_adjustment_lines: the source adjustment
            // may be deleted/recreated while this layer must retain historical cost.
            $table->unsignedInteger('source_stock_adjustment_line_id')->nullable()->index();
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('location_id')->index();
            $table->unsignedInteger('product_id')->index();
            $table->unsignedInteger('variation_id')->index();
            $table->decimal('quantity_added', 22, 4);
            $table->decimal('quantity_remaining', 22, 4);
            $table->decimal('unit_price', 22, 4)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(
                ['business_id', 'location_id', 'variation_id', 'is_active', 'quantity_remaining'],
                'stock_surplus_lookup_idx'
            );
        });

        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('source_stock_surplus_layer_id')
                ->nullable()
                ->after('purchase_line_id');
            $table->index('source_stock_surplus_layer_id', 'tspl_surplus_layer_idx');
        });

        // Backfill source layers for existing negative stock-adjustment lines.
        // Their unit_price is the saved price snapshot. No purchase lines are created.
        $source_lines = DB::table('stock_adjustment_lines as sal')
            ->join('transactions as t', 'sal.transaction_id', '=', 't.id')
            ->join('variations as v', 'sal.variation_id', '=', 'v.id')
            ->where('t.type', 'stock_adjustment')
            ->where('sal.quantity', '<', 0)
            ->whereNull('sal.removed_purchase_line')
            ->whereNull('sal.lot_no_line_id')
            ->select(
                'sal.id',
                'sal.product_id',
                'sal.variation_id',
                'sal.quantity',
                DB::raw('COALESCE(NULLIF(sal.unit_price, 0), v.dpp_inc_tax) as unit_price'),
                'sal.created_at',
                'sal.updated_at',
                't.business_id',
                't.location_id',
                't.created_at as transaction_created_at'
            )
            ->orderBy('sal.id')
            ->chunk(1000, function ($source_lines) {
                $layer_rows = [];

                foreach ($source_lines as $line) {
                    $quantity = abs((float) $line->quantity);
                    if ($quantity <= 0) {
                        continue;
                    }

                    $layer_rows[] = [
                        'source_stock_adjustment_line_id' => $line->id,
                        'business_id' => $line->business_id,
                        'location_id' => $line->location_id,
                        'product_id' => $line->product_id,
                        'variation_id' => $line->variation_id,
                        'quantity_added' => $quantity,
                        'quantity_remaining' => $quantity,
                        'unit_price' => $line->unit_price,
                        'created_at' => $line->created_at ?: $line->transaction_created_at,
                        'updated_at' => $line->updated_at ?: $line->transaction_created_at,
                    ];
                }

                if (! empty($layer_rows)) {
                    DB::table('stock_surplus_layers')->insert($layer_rows);
                }
            });

        // Existing zero-purchase-line mappings predate source-layer references.
        // Consume their net quantities from the oldest eligible layers so those
        // units are not allocated a second time after deployment. We deliberately
        // leave the old mappings unlinked: their exact historical source cannot
        // always be reconstructed after returns/adjustment edits.
        $layers = DB::table('stock_surplus_layers')->orderBy('id')->get();
        $layer_buckets = [];
        foreach ($layers as $layer) {
            $key = $layer->business_id.':'.$layer->location_id.':'.$layer->variation_id;
            if (! isset($layer_buckets[$key])) {
                $layer_buckets[$key] = [];
            }
            $layer_buckets[$key][] = [
                'id' => $layer->id,
                'created_at' => $layer->created_at,
                'remaining' => (float) $layer->quantity_remaining,
            ];
        }

        $legacy_mappings = DB::table('transaction_sell_lines_purchase_lines as tspl')
            ->leftJoin('transaction_sell_lines as tsl', 'tspl.sell_line_id', '=', 'tsl.id')
            ->leftJoin('transactions as sale', 'tsl.transaction_id', '=', 'sale.id')
            ->leftJoin('stock_adjustment_lines as consumer_sal', 'tspl.stock_adjustment_line_id', '=', 'consumer_sal.id')
            ->leftJoin('transactions as adjustment', 'consumer_sal.transaction_id', '=', 'adjustment.id')
            ->where('tspl.purchase_line_id', 0)
            ->where(function ($query) {
                $query->whereNotNull('tspl.sell_line_id')
                    ->orWhereNotNull('tspl.stock_adjustment_line_id');
            })
            ->select(
                'tspl.quantity',
                'tspl.qty_returned',
                'tspl.created_at',
                DB::raw('COALESCE(sale.business_id, adjustment.business_id) as business_id'),
                DB::raw('COALESCE(sale.location_id, adjustment.location_id) as location_id'),
                DB::raw('COALESCE(tsl.variation_id, consumer_sal.variation_id) as variation_id'),
                'tspl.sell_line_id',
                'tspl.stock_adjustment_line_id'
            )
            ->orderBy('tspl.created_at')
            ->orderBy('tspl.id')
            ->chunk(1000, function ($legacy_mappings) use (&$layer_buckets) {
                foreach ($legacy_mappings as $mapping) {
                    if (empty($mapping->business_id) || empty($mapping->location_id) || empty($mapping->variation_id)) {
                        continue;
                    }

                    $key = $mapping->business_id.':'.$mapping->location_id.':'.$mapping->variation_id;
                    if (empty($layer_buckets[$key])) {
                        continue;
                    }

                    $quantity_to_consume = (float) $mapping->quantity;
                    if (! empty($mapping->sell_line_id)) {
                        $quantity_to_consume = max(0, $quantity_to_consume - (float) $mapping->qty_returned);
                    }

                    if ($quantity_to_consume <= 0) {
                        continue;
                    }

                    foreach ($layer_buckets[$key] as &$layer) {
                        if ($quantity_to_consume <= 0) {
                            break;
                        }
                        if ($layer['remaining'] <= 0 || (
                            ! empty($mapping->created_at) &&
                            ! empty($layer['created_at']) &&
                            $layer['created_at'] > $mapping->created_at
                        )) {
                            continue;
                        }

                        $consumed = min($quantity_to_consume, $layer['remaining']);
                        $layer['remaining'] -= $consumed;
                        $quantity_to_consume -= $consumed;
                    }
                    unset($layer);
                }
            });

        foreach ($layer_buckets as $bucket) {
            foreach ($bucket as $layer) {
                DB::table('stock_surplus_layers')
                    ->where('id', $layer['id'])
                    ->update(['quantity_remaining' => max(0, $layer['remaining'])]);
            }
        }
    }

    public function down()
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->dropIndex('tspl_surplus_layer_idx');
            $table->dropColumn('source_stock_surplus_layer_id');
        });

        Schema::dropIfExists('stock_surplus_layers');
    }
};
