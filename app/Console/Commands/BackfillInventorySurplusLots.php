<?php

namespace App\Console\Commands;

use App\Inventory;
use App\StockAdjustmentLine;
use App\Transaction;
use App\Utils\InventorySurplusUtil;
use DB;
use Illuminate\Console\Command;

class BackfillInventorySurplusLots extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventaire:backfill-surplus-lots
                            {--apply : Write the lots. Without it the command only shows what it would do}
                            {--business= : Only this business id}
                            {--inventory= : Only this inventory id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the purchase lines missing for surplus found in past inventories, so the extra stock can be sold.';

    protected $surplusUtil;

    public function __construct(InventorySurplusUtil $surplusUtil)
    {
        parent::__construct();

        $this->surplusUtil = $surplusUtil;
    }

    /**
     * Execute the console command.
     *
     * For every inventory that recorded a surplus and has no lot yet, a lot is created for each
     * surplus line, capped to the quantity that is currently in stock but that no purchase line can
     * supply. Stock quantities are never changed. Running it again does nothing once the lots exist.
     *
     * @return int
     */
    public function handle()
    {
        $apply = (bool) $this->option('apply');

        $inventories = Inventory::query()
            ->whereNotNull('stock_adjustment_transaction_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('transactions as lot')
                    ->whereColumn('lot.inventory_id', 'inventories.id')
                    ->where('lot.type', 'opening_stock');
            })
            ->when($this->option('business'), function ($query, $business_id) {
                $query->where('business_id', $business_id);
            })
            ->when($this->option('inventory'), function ($query, $inventory_id) {
                $query->where('id', $inventory_id);
            })
            ->orderBy('inventory_date')
            ->orderBy('id')
            ->get();

        $rows = [];
        // Quantities already covered by lots planned in this run, per business/location/variation.
        $planned = [];
        $lot_count = 0;

        foreach ($inventories as $inventory) {
            $adjustment = Transaction::where('id', $inventory->stock_adjustment_transaction_id)
                ->where('type', 'stock_adjustment')
                ->first();
            if (empty($adjustment)) {
                continue;
            }

            $surplus_lines = StockAdjustmentLine::where('transaction_id', $adjustment->id)
                ->where('quantity', '<', 0)
                ->orderBy('id')
                ->get();
            if ($surplus_lines->isEmpty()) {
                continue;
            }

            $lot_lines = [];
            foreach ($surplus_lines as $line) {
                $key = $inventory->business_id.'-'.$inventory->location_id.'-'.$line->variation_id;
                $surplus = abs((float) $line->quantity);
                $untracked = $this->surplusUtil->untrackedQuantity(
                    $inventory->business_id,
                    $inventory->location_id,
                    $line->variation_id
                ) - ($planned[$key] ?? 0);
                $lot_quantity = round(max(0, min($surplus, $untracked)), 4);

                $rows[] = [
                    $inventory->id,
                    $inventory->ref_no,
                    $inventory->location_id,
                    $line->variation_id,
                    $surplus,
                    round($untracked, 4),
                    $lot_quantity,
                ];

                if ($lot_quantity > 0) {
                    $planned[$key] = ($planned[$key] ?? 0) + $lot_quantity;
                    $lot_lines[] = [
                        'product_id' => $line->product_id,
                        'variation_id' => $line->variation_id,
                        'quantity' => $lot_quantity,
                        'unit_price' => $line->unit_price,
                    ];
                }
            }

            if ($apply && ! empty($lot_lines)) {
                DB::transaction(function () use ($inventory, $lot_lines, &$lot_count) {
                    DB::table('variations')
                        ->whereIn('id', collect($lot_lines)->pluck('variation_id')->unique()->sort()->values()->all())
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get(['id']);

                    $this->surplusUtil->createLot($inventory, $lot_lines, $inventory->updated_by ?: $inventory->created_by);
                    $lot_count++;
                });
                // The lot now exists, so later iterations must see it in the allocatable quantity.
                foreach ($lot_lines as $lot_line) {
                    $key = $inventory->business_id.'-'.$inventory->location_id.'-'.$lot_line['variation_id'];
                    $planned[$key] = max(0, ($planned[$key] ?? 0) - $lot_line['quantity']);
                }
            }
        }

        if (empty($rows)) {
            $this->info('No inventory surplus without a lot was found.');

            return 0;
        }

        $this->table(
            ['inventory_id', 'ref', 'location_id', 'variation_id', 'surplus', 'stock without purchase line', 'lot quantity'],
            $rows
        );

        if ($apply) {
            $this->info($lot_count.' lot(s) created.');
        } else {
            $this->warn('Dry run: nothing was written. Run again with --apply to create the lots.');
        }

        return 0;
    }
}
