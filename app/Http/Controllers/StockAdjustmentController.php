<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\PurchaseLine;
use App\Transaction;
use App\Variation;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Datatables;
use DB;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use App\Events\StockAdjustmentCreatedOrModified;

class StockAdjustmentController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $productUtil;

    protected $transactionUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(ProductUtil $productUtil, TransactionUtil $transactionUtil, ModuleUtil $moduleUtil)
    {
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

        if (! auth()->user()->can('purchase.view') && ! auth()->user()->can('purchase.create') && ! auth()->user()->can('view_own_purchase')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $stock_adjustments = Transaction::join(
                'business_locations AS BL',
                'transactions.location_id',
                '=',
                'BL.id'
            )
                ->leftJoin('users as u', 'transactions.created_by', '=', 'u.id')
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'stock_adjustment')
                    ->where(function ($query) {
                        $query->whereNull('transactions.adjustment_type')
                            ->orWhere('transactions.adjustment_type', '!=', 'inventory');
                    })
                    ->select(
                        'transactions.id',
                        'transaction_date',
                        'ref_no',
                        'BL.name as location_name',
                        'adjustment_type',
                        'final_total',
                        'total_amount_recovered',
                        'additional_notes',
                        'transactions.id as DT_RowId',
                        DB::raw("CONCAT(COALESCE(u.surname, ''),' ',COALESCE(u.first_name, ''),' ',COALESCE(u.last_name,'')) as added_by")
                    );

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $stock_adjustments->whereIn('transactions.location_id', $permitted_locations);
            }

            $hide = '';
            $start_date = request()->get('start_date');
            $end_date = request()->get('end_date');
            if (! empty($start_date) && ! empty($end_date)) {
                $stock_adjustments->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
                $hide = 'hide';
            }
            $location_id = request()->get('location_id');
            if (! empty($location_id)) {
                $stock_adjustments->where('transactions.location_id', $location_id);
            }

            if (! auth()->user()->can('purchase.view') && auth()->user()->can('view_own_purchase')) {
                $stock_adjustments->where('transactions.created_by', request()->session()->get('user.id'));
            }

            if(! auth()->user()->can('purchase.delete')){
                $hide = 'hide';
            }

            return Datatables::of($stock_adjustments)
                ->addColumn('action',
                    '<button type="button" data-href="{{action([\App\Http\Controllers\StockAdjustmentController::class, \'show\'], [$id]) }}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-primary btn-modal" data-container=".view_modal"><i class="fa fa-eye" aria-hidden="true"></i> @lang("messages.view")</button>
                 &nbsp;
                    <a href="{{ action([\App\Http\Controllers\StockAdjustmentController::class, \'edit\'], [$id]) }}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-warning"><i class="fa fa-edit" aria-hidden="true"></i> @lang("messages.edit")</a>
                 &nbsp;
                    <button type="button" data-href="{{  action([\App\Http\Controllers\StockAdjustmentController::class, \'destroy\'], [$id]) }}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-error delete_stock_adjustment '.$hide.'"><i class="fa fa-trash" aria-hidden="true"></i> @lang("messages.delete")</button>')
                ->removeColumn('id')
                ->editColumn(
                    'final_total',
                    function ($row) {
                        if (auth()->user()->can('view_purchase_price')) {
                            return $this->transactionUtil->num_f($row->final_total, true);                     
                         } else {
                            return '<span>-</span>';
                        }
                        
                    }
                )

                ->editColumn(
                    'total_amount_recovered',
                    function ($row) {
                        if (auth()->user()->can('view_purchase_price')) {
                            return $this->transactionUtil->num_f($row->total_amount_recovered, true);                    
                         } else {
                            return '<span>-</span>';
                        }
                    }
                )
                ->editColumn('transaction_date', '{{@format_datetime($transaction_date)}}')
                ->editColumn('adjustment_type', function ($row) {
                    return __('stock_adjustment.'.$row->adjustment_type);
                })
                ->setRowAttr([
                    'data-href' => function ($row) {
                        return  action([\App\Http\Controllers\StockAdjustmentController::class, 'show'], [$row->id]);
                    }, ])
                ->rawColumns(['final_total', 'action', 'total_amount_recovered'])
                ->make(true);
        }

        return view('stock_adjustment.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $business_locations = BusinessLocation::forDropdown($business_id);

        return view('stock_adjustment.create')
                ->with(compact('business_locations'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input_data = $request->only(['location_id', 'transaction_date', 'adjustment_type', 'additional_notes', 'total_amount_recovered', 'final_total', 'ref_no']);
            $this->validateLossAdjustmentType($input_data['adjustment_type'] ?? null);
            $business_id = $request->session()->get('user.business_id');

            //Check subscription before opening a transaction to avoid returning with an open transaction.
            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\StockAdjustmentController::class, 'index']));
            }

            $permitted_locations = auth()->user()->permitted_locations();
            $location_query = BusinessLocation::where('business_id', $business_id)
                ->where('id', $input_data['location_id'] ?? null);
            if ($permitted_locations != 'all') {
                $location_query->whereIn('id', $permitted_locations);
            }
            if (! $location_query->exists()) {
                throw new \InvalidArgumentException('Invalid business location for stock adjustment.');
            }

            $products = $this->normalizeStockAdjustmentProducts($request->input('products'), $business_id);
            $this->validateStockAdjustmentLots($products, $business_id, $input_data['location_id']);

            DB::beginTransaction();
            $user_id = $request->session()->get('user.id');

            $input_data['type'] = 'stock_adjustment';
            $input_data['business_id'] = $business_id;
            $input_data['created_by'] = $user_id;
            $input_data['transaction_date'] = $this->productUtil->uf_date($input_data['transaction_date'], true);
            $input_data['total_amount_recovered'] = $this->productUtil->num_uf($input_data['total_amount_recovered']);

            //Update reference count
            $ref_count = $this->productUtil->setAndGetReferenceCount('stock_adjustment');
            //Generate reference number
            if (empty($input_data['ref_no'])) {
                $input_data['ref_no'] = $this->productUtil->generateReferenceNumber('stock_adjustment', $ref_count,$business_id,'PS-');
            }

            $this->lockStockAdjustmentVariations(collect($products)->pluck('variation_id')->all());

            if (! empty($products)) {
                $product_data = [];

                foreach ($products as $product) {
                    $adjustment_line = [
                        'product_id' => $product['product_id'],
                        'variation_id' => $product['variation_id'],
                        'quantity' => (float) $product['quantity'],
                        'unit_price' => (float) $product['unit_price'],
                    ];
                    if (! empty($product['lot_no_line_id'])) {
                        //Add lot_no_line_id to stock adjustment line
                        $adjustment_line['lot_no_line_id'] = $product['lot_no_line_id'];
                    }
                    $product_data[] = $adjustment_line;

                    //Decrease available quantity
                    $this->productUtil->decreaseProductQuantity(
                        $product['product_id'],
                        $product['variation_id'],
                        $input_data['location_id'],
                        (float) $product['quantity']
                    );
                }

                $stock_adjustment = Transaction::create($input_data);
                $stock_adjustment->stock_adjustment_lines()->createMany($product_data);

                //Map Stock adjustment & Purchase.
                $business = ['id' => $business_id,
                    'accounting_method' => $request->session()->get('business.accounting_method'),
                    'location_id' => $input_data['location_id'],
                ];
                $this->transactionUtil->mapPurchaseSell($business, $stock_adjustment->stock_adjustment_lines, 'stock_adjustment');

                //event(new StockAdjustmentCreatedOrModified($stock_adjustment, 'added'));

                $this->transactionUtil->activityLog($stock_adjustment, 'added', null, [], false);
            }

            $output = ['success' => 1,
                'msg' => __('stock_adjustment.stock_adjustment_added_successfully'),
            ];

            DB::commit();

            //Telegram: low / out-of-stock check (after commit, never throws)
            if (isset($stock_adjustment)) {
                app(\App\Services\Telegram\TelegramNotifier::class)->stockLevelsForTransaction($stock_adjustment->id);
            }
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $msg = trans('messages.something_went_wrong');

            if ($e instanceof \App\Exceptions\PurchaseSellMismatch || $e instanceof \RuntimeException || $e instanceof \InvalidArgumentException) {
                $msg = $e->getMessage();
            }

            $output = ['success' => 0,
                'msg' => $msg,
            ];
        }

        return redirect('stock-adjustments')->with('status', $output);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (! auth()->user()->can('purchase.view')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->session()->get('user.business_id');
        $stock_adjustment = Transaction::where('transactions.business_id', $business_id)
                    ->where('transactions.id', $id)
                    ->where('transactions.type', 'stock_adjustment')
                    ->where(function ($query) {
                        $query->whereNull('transactions.adjustment_type')
                            ->orWhere('transactions.adjustment_type', '!=', 'inventory');
                    })
                    ->with(['stock_adjustment_lines', 'location', 'business', 'stock_adjustment_lines.variation', 'stock_adjustment_lines.variation.product', 'stock_adjustment_lines.variation.product_variation', 'stock_adjustment_lines.lot_details'])
                    ->firstOrFail();

        $lot_n_exp_enabled = false;
        if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
            $lot_n_exp_enabled = true;
        }

        $activities = Activity::forSubject($stock_adjustment)
           ->with(['causer', 'subject'])
           ->latest()
           ->get();

        return view('stock_adjustment.show')
                ->with(compact('stock_adjustment', 'lot_n_exp_enabled', 'activities'));
    }

    /**
     * Show the form for editing the specified stock adjustment.
     */
    public function edit($id)
    {
        if (! auth()->user()->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $stock_adjustment_query = Transaction::where('business_id', $business_id)
            ->where('type', 'stock_adjustment')
            ->where(function ($query) {
                $query->whereNull('adjustment_type')
                    ->orWhere('adjustment_type', '!=', 'inventory');
            });

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $stock_adjustment_query->whereIn('location_id', $permitted_locations);
        }

        $stock_adjustment = $stock_adjustment_query
            ->with(['stock_adjustment_lines', 'location'])
            ->findOrFail($id);

        $business_locations = BusinessLocation::forDropdown($business_id);
        $location_id = $stock_adjustment->location_id;
        $lines = $stock_adjustment->stock_adjustment_lines->sortBy('id')->values();
        $variation_ids = $lines->pluck('variation_id')->unique()->values()->all();
        $existing_quantity_by_variation = [];
        $restored_quantity_by_lot = [];

        foreach ($lines as $existing_line) {
            $existing_quantity_by_variation[$existing_line->variation_id] =
                ($existing_quantity_by_variation[$existing_line->variation_id] ?? 0) + (float) $existing_line->quantity;

            if (! empty($existing_line->lot_no_line_id)) {
                $restored_quantity_by_lot[$existing_line->lot_no_line_id] =
                    ($restored_quantity_by_lot[$existing_line->lot_no_line_id] ?? 0) + (float) $existing_line->quantity;
            }
        }

        // Fetch all row data in one query instead of issuing one product lookup per line.
        $products_by_variation = Variation::join('products AS p', 'variations.product_id', '=', 'p.id')
            ->leftJoin('product_variations AS pv', 'variations.product_variation_id', '=', 'pv.id')
            ->leftJoin('variation_location_details AS vld', function ($join) use ($location_id) {
                $join->on('variations.id', '=', 'vld.variation_id')
                    ->where('vld.location_id', '=', $location_id);
            })
            ->leftJoin('units', 'p.unit_id', '=', 'units.id')
            ->where('p.business_id', $business_id)
            ->whereIn('variations.id', $variation_ids)
            ->select(
                DB::raw("IF(COALESCE(pv.is_dummy, 1) = 0, CONCAT(p.name, ' (', pv.name, ':', variations.name, ')'), p.name) AS product_name"),
                'p.id as product_id',
                'p.enable_stock',
                'p.type as product_type',
                DB::raw("COALESCE(pv.name, '') as product_variation_name"),
                DB::raw('COALESCE(pv.is_dummy, 1) as is_dummy'),
                'variations.name as variation_name',
                'variations.sub_sku',
                DB::raw('COALESCE(vld.qty_available, 0) as qty_available'),
                'variations.dpp_inc_tax',
                'variations.id as variation_id',
                'variations.combo_variations',
                'units.short_name as unit',
                'units.id as unit_id',
                'units.allow_decimal as unit_allow_decimal'
            )
            ->get()
            ->keyBy('variation_id');

        $lot_tracking_enabled = request()->session()->get('business.enable_lot_number') == 1
            || request()->session()->get('business.enable_product_expiry') == 1;
        $lot_numbers_by_variation = collect();

        if ($lot_tracking_enabled) {
            // For rows without an explicit lot, restore the quantities previously allocated
            // by FIFO/LIFO mapping so each lot's edit limit reflects the full original adjustment.
            $unassigned_line_ids = $lines->filter(function ($line) {
                return empty($line->lot_no_line_id);
            })->pluck('id')->all();

            if (! empty($unassigned_line_ids)) {
                $mapped_lot_quantities = DB::table('transaction_sell_lines_purchase_lines as tsp')
                    ->join('stock_adjustment_lines as sal', 'sal.id', '=', 'tsp.stock_adjustment_line_id')
                    ->whereIn('sal.id', $unassigned_line_ids)
                    ->where('tsp.purchase_line_id', '>', 0)
                    ->select('tsp.purchase_line_id', DB::raw('SUM(tsp.quantity) as quantity_to_restore'))
                    ->groupBy('tsp.purchase_line_id')
                    ->get();

                foreach ($mapped_lot_quantities as $mapped_lot) {
                    $restored_quantity_by_lot[$mapped_lot->purchase_line_id] =
                        ($restored_quantity_by_lot[$mapped_lot->purchase_line_id] ?? 0) + (float) $mapped_lot->quantity_to_restore;
                }
            }
        }

        if ($lot_tracking_enabled && ! empty($variation_ids)) {
            $lot_query = PurchaseLine::join('transactions as T', 'purchase_lines.transaction_id', '=', 'T.id')
                ->where('T.business_id', $business_id)
                ->where('T.location_id', $location_id)
                ->whereIn('T.type', ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'])
                ->where('T.status', 'received')
                ->whereIn('purchase_lines.variation_id', $variation_ids);

            if (request()->session()->get('business.enable_product_expiry') == 0) {
                $lot_query->whereNotNull('purchase_lines.lot_number');
            }

            $lot_numbers_by_variation = $lot_query
                ->whereRaw('(purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned + purchase_lines.mfg_quantity_used) <= purchase_lines.quantity')
                ->select(
                    'purchase_lines.id as purchase_line_id',
                    'purchase_lines.variation_id',
                    'purchase_lines.lot_number',
                    'purchase_lines.exp_date',
                    DB::raw('(purchase_lines.quantity - (purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned + purchase_lines.mfg_quantity_used)) AS qty_available')
                )
                ->get()
                ->groupBy('variation_id');

            // A fully depleted/over-adjusted selected lot must still be present so the
            // original adjustment can be edited without silently losing its lot reference.
            $selected_lot_ids = $lines->pluck('lot_no_line_id')->filter()->unique()->values()->all();
            $loaded_lot_ids = $lot_numbers_by_variation->flatten(1)->pluck('purchase_line_id')->all();
            $missing_selected_lot_ids = array_values(array_diff($selected_lot_ids, $loaded_lot_ids));

            if (! empty($missing_selected_lot_ids)) {
                $missing_lots = PurchaseLine::join('transactions as T', 'purchase_lines.transaction_id', '=', 'T.id')
                    ->where('T.business_id', $business_id)
                    ->where('T.location_id', $location_id)
                    ->whereIn('T.type', ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'])
                    ->where('T.status', 'received')
                    ->whereIn('purchase_lines.id', $missing_selected_lot_ids)
                    ->whereIn('purchase_lines.variation_id', $variation_ids)
                    ->select(
                        'purchase_lines.id as purchase_line_id',
                        'purchase_lines.variation_id',
                        'purchase_lines.lot_number',
                        'purchase_lines.exp_date',
                        DB::raw('(purchase_lines.quantity - (purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned + purchase_lines.mfg_quantity_used)) AS qty_available')
                    )
                    ->get()
                    ->groupBy('variation_id');

                foreach ($missing_lots as $variation_id => $missing_variation_lots) {
                    $lot_numbers_by_variation[$variation_id] = collect($lot_numbers_by_variation->get($variation_id, []))
                        ->concat($missing_variation_lots)
                        ->values();
                }
            }
        }

        $edit_lines = [];
        foreach ($lines as $row_index => $line) {
            if (! isset($products_by_variation[$line->variation_id])) {
                // Do not render a partial row with missing product/variation data.
                abort(404, 'A product in this stock adjustment is no longer available.');
            }

            $product = clone $products_by_variation[$line->variation_id];
            if ($product->product_type == 'combo') {
                $product->qty_available = $this->productUtil->calculateComboQuantity(
                    $location_id,
                    $product->combo_variations
                );
            }

            $existing_quantity = (float) $line->quantity;
            $product->formatted_qty_available = $this->productUtil->num_f($product->qty_available);
            $product->quantity_ordered = $existing_quantity;
            $product->dpp_inc_tax = (float) $line->unit_price;
            $product->lot_no_line_id = $line->lot_no_line_id;
            // The original adjustment quantity is already deducted from current stock.
            $product->max_qty_available = max(0, (float) $product->qty_available) + $existing_quantity_by_variation[$line->variation_id];
            $product->formatted_max_qty_available = $this->productUtil->num_f($product->max_qty_available);

            $row_lots = [];
            if ($lot_tracking_enabled) {
                foreach ($lot_numbers_by_variation->get($line->variation_id, collect()) as $lot_number) {
                    $lot_number = clone $lot_number;
                    $quantity_to_restore = $restored_quantity_by_lot[$lot_number->purchase_line_id] ?? 0;
                    if ($quantity_to_restore > 0) {
                        $lot_number->qty_available = max(0, (float) $lot_number->qty_available) + $quantity_to_restore;
                    }
                    $lot_number->qty_formated = $this->productUtil->num_f($lot_number->qty_available);
                    $row_lots[] = $lot_number;
                }
            }

            $product->lot_numbers = $row_lots;
            $edit_lines[] = [
                'product' => $product,
                'sub_units' => [],
            ];
        }

        return view('stock_adjustment.edit')
            ->with(compact('stock_adjustment', 'business_locations', 'edit_lines'));
    }

    /**
     * Update the specified stock adjustment.
     * Strategy: cancel the effect of the old lines (stock + purchase mapping), then apply the new ones.
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');
            $this->validateLossAdjustmentType($request->input('adjustment_type'));

            //Check if subscribed or not
            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\StockAdjustmentController::class, 'index']));
            }

            $products = $this->normalizeStockAdjustmentProducts($request->input('products'), $business_id);

            DB::beginTransaction();

            $stock_adjustment_query = Transaction::where('business_id', $business_id)
                ->where('type', 'stock_adjustment')
                ->where(function ($query) {
                    $query->whereNull('adjustment_type')
                        ->orWhere('adjustment_type', '!=', 'inventory');
                });

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $stock_adjustment_query->whereIn('location_id', $permitted_locations);
            }

            $stock_adjustment = $stock_adjustment_query
                ->with(['stock_adjustment_lines'])
                ->lockForUpdate()
                ->findOrFail($id);
            $this->validateStockAdjustmentLots($products, $business_id, $stock_adjustment->location_id);
            $before = $stock_adjustment->replicate();

            // Lock old and replacement variations together before reversing any stock.
            $variation_ids = $stock_adjustment->stock_adjustment_lines->pluck('variation_id')->all();
            $variation_ids = array_merge($variation_ids, collect($products)->pluck('variation_id')->all());
            $this->lockStockAdjustmentVariations($variation_ids);

            //1. Cancel the previous effect: give the quantities back and remove the purchase mapping
            $line_ids = [];
            foreach ($stock_adjustment->stock_adjustment_lines as $old_line) {
                $this->productUtil->updateProductQuantity(
                    $stock_adjustment->location_id,
                    $old_line->product_id,
                    $old_line->variation_id,
                    $this->productUtil->num_f($old_line->quantity)
                );
                $line_ids[] = $old_line->id;
            }
            if (! empty($line_ids)) {
                $this->transactionUtil->mapPurchaseQuantityForDeleteStockAdjustment($line_ids);
                $stock_adjustment->stock_adjustment_lines()->delete();
            }

            //2. Update header (the location can not be changed)
            $input_data = $request->only(['transaction_date', 'adjustment_type', 'additional_notes', 'total_amount_recovered', 'final_total', 'ref_no']);
            $input_data['transaction_date'] = $this->productUtil->uf_date($input_data['transaction_date'], true);
            $input_data['total_amount_recovered'] = $this->productUtil->num_uf($input_data['total_amount_recovered']);
            if (empty($input_data['ref_no'])) {
                unset($input_data['ref_no']);
            }
            $stock_adjustment->update($input_data);

            //3. Apply the new lines
            $product_data = [];
            foreach ($products as $product) {
                $adjustment_line = [
                    'product_id' => $product['product_id'],
                    'variation_id' => $product['variation_id'],
                    'quantity' => (float) $product['quantity'],
                    'unit_price' => (float) $product['unit_price'],
                ];
                if (! empty($product['lot_no_line_id'])) {
                    $adjustment_line['lot_no_line_id'] = $product['lot_no_line_id'];
                }
                $product_data[] = $adjustment_line;

                $this->productUtil->decreaseProductQuantity(
                    $product['product_id'],
                    $product['variation_id'],
                    $stock_adjustment->location_id,
                    (float) $product['quantity']
                );
            }
            $stock_adjustment->stock_adjustment_lines()->createMany($product_data);
            $stock_adjustment->load('stock_adjustment_lines');

            $business = ['id' => $business_id,
                'accounting_method' => $request->session()->get('business.accounting_method'),
                'location_id' => $stock_adjustment->location_id,
            ];
            $this->transactionUtil->mapPurchaseSell($business, $stock_adjustment->stock_adjustment_lines, 'stock_adjustment');

            $this->transactionUtil->activityLog($stock_adjustment, 'edited', $before, [], false);

            $output = ['success' => 1,
                'msg' => __('lang_v1.updated_succesfully'),
            ];

            DB::commit();
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $msg = trans('messages.something_went_wrong');

            if ($e instanceof \App\Exceptions\PurchaseSellMismatch || $e instanceof \InvalidArgumentException) {
                $msg = $e->getMessage();
            }

            $output = ['success' => 0,
                'msg' => $msg,
            ];
        }

        return redirect('stock-adjustments')->with('status', $output);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('purchase.delete')) {
            abort(403, 'Unauthorized action.');
        }
        try {
            if (request()->ajax()) {
                $business_id = request()->session()->get('user.business_id');
                $permitted_locations = auth()->user()->permitted_locations();

                DB::beginTransaction();

                $business_id = request()->session()->get('user.business_id');
                $stock_adjustment_query = Transaction::where('business_id', $business_id)
                    ->where('id', $id)
                    ->where('type', 'stock_adjustment')
                    ->where(function ($query) {
                        $query->whereNull('adjustment_type')
                            ->orWhere('adjustment_type', '!=', 'inventory');
                    });

                $permitted_locations = auth()->user()->permitted_locations();
                if ($permitted_locations != 'all') {
                    $stock_adjustment_query->whereIn('location_id', $permitted_locations);
                }

                $stock_adjustment = $stock_adjustment_query
                    ->with(['stock_adjustment_lines'])
                    ->lockForUpdate()
                    ->firstOrFail();

                // Lock all affected variations before restoring stock and deleting mappings.
                $stock_adjustment_lines = $stock_adjustment->stock_adjustment_lines;
                $this->lockStockAdjustmentVariations($stock_adjustment_lines->pluck('variation_id')->all());

                //Add deleted product quantity to available quantity
                if (! empty($stock_adjustment_lines)) {
                    $line_ids = [];
                    foreach ($stock_adjustment_lines as $stock_adjustment_line) {
                        $this->productUtil->updateProductQuantity(
                            $stock_adjustment->location_id,
                            $stock_adjustment_line->product_id,
                            $stock_adjustment_line->variation_id,
                            $this->productUtil->num_f($stock_adjustment_line->quantity)
                        );
                        $line_ids[] = $stock_adjustment_line->id;
                    }

                    $this->transactionUtil->mapPurchaseQuantityForDeleteStockAdjustment($line_ids);
                }
                $stock_adjustment->delete();

           //     event( new StockAdjustmentCreatedOrModified($stock_adjustment, 'deleted'));


                //Remove Mapping between stock adjustment & purchase.

                $output = ['success' => 1,
                    'msg' => __('stock_adjustment.delete_success'),
                ];

                DB::commit();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Only operational loss reasons may be submitted through the loss-adjustment workflow.
     * Inventory reconciliation transactions are created exclusively by InventaireController.
     */
    private function validateLossAdjustmentType($type)
    {
        $allowed_types = [
            'normal', 'abnormal', 'theft', 'expired', 'damaged',
            'transport_damage', 'unknown', 'other',
        ];

        if (! is_string($type) || ! in_array($type, $allowed_types, true)) {
            throw new \InvalidArgumentException('Invalid stock loss reason.');
        }
    }

    /**
     * Normalize and validate stock adjustment rows before changing stock or purchase mappings.
     *
     * @param  mixed  $products
     * @return array
     */
    private function normalizeStockAdjustmentProducts($products, $business_id)
    {
        if (! is_array($products) || empty($products)) {
            throw new \InvalidArgumentException(__('lang_v1.no_products_added'));
        }

        foreach ($products as $index => $product) {
            if (
                ! is_array($product)
                || ! isset($product['product_id'], $product['variation_id'], $product['quantity'])
                || ! is_numeric($product['product_id'])
                || ! is_numeric($product['variation_id'])
                || (int) $product['product_id'] <= 0
                || (int) $product['variation_id'] <= 0
            ) {
                throw new \InvalidArgumentException('Invalid product row in stock adjustment.');
            }

            $quantity = $this->productUtil->num_uf($product['quantity']);
            $unit_price = $this->productUtil->num_uf($product['unit_price'] ?? 0);

            if (! is_numeric($quantity) || (float) $quantity <= 0) {
                throw new \InvalidArgumentException('Stock adjustment quantities must be greater than zero.');
            }

            if (! is_numeric($unit_price) || (float) $unit_price < 0) {
                throw new \InvalidArgumentException('Stock adjustment unit prices must be zero or greater.');
            }

            $products[$index]['product_id'] = (int) $product['product_id'];
            $products[$index]['variation_id'] = (int) $product['variation_id'];
            $products[$index]['quantity'] = (float) $quantity;
            $products[$index]['unit_price'] = (float) $unit_price;

            if (! empty($product['lot_no_line_id'])) {
                if (! is_numeric($product['lot_no_line_id']) || (int) $product['lot_no_line_id'] <= 0) {
                    throw new \InvalidArgumentException('Invalid lot selected for stock adjustment.');
                }
                $products[$index]['lot_no_line_id'] = (int) $product['lot_no_line_id'];
            }
        }

        $products = array_values($products);
        $variation_ids = array_values(array_unique(array_column($products, 'variation_id')));
        $variation_details = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->leftJoin('units', 'p.unit_id', '=', 'units.id')
            ->where('p.business_id', $business_id)
            ->whereIn('variations.id', $variation_ids)
            ->select(
                'variations.id as variation_id',
                'p.id as product_id',
                DB::raw('COALESCE(units.allow_decimal, 0) as unit_allow_decimal')
            )
            ->get()
            ->keyBy('variation_id');

        foreach ($products as $product) {
            $variation = $variation_details->get($product['variation_id']);
            if (empty($variation) || (int) $variation->product_id !== (int) $product['product_id']) {
                throw new \InvalidArgumentException('A product variation does not belong to this business or product.');
            }

            if ((int) $variation->unit_allow_decimal !== 1 && abs($product['quantity'] - round($product['quantity'])) > 0.0000001) {
                throw new \InvalidArgumentException('This product unit does not allow decimal quantities.');
            }
        }

        return $products;
    }

    /**
     * Validate lot ownership against the selected business, location and variation.
     *
     * @param  array  $products
     * @return void
     */
    private function validateStockAdjustmentLots($products, $business_id, $location_id)
    {
        $lot_ids = array_values(array_unique(array_filter(array_column($products, 'lot_no_line_id'))));
        if (empty($lot_ids)) {
            return;
        }

        $lots = PurchaseLine::join('transactions as T', 'purchase_lines.transaction_id', '=', 'T.id')
            ->where('T.business_id', $business_id)
            ->where('T.location_id', $location_id)
            ->whereIn('T.type', ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'])
            ->where('T.status', 'received')
            ->whereIn('purchase_lines.id', $lot_ids)
            ->select('purchase_lines.id', 'purchase_lines.variation_id')
            ->get()
            ->keyBy('id');

        foreach ($products as $product) {
            if (empty($product['lot_no_line_id'])) {
                continue;
            }

            $lot = $lots->get($product['lot_no_line_id']);
            if (empty($lot) || (int) $lot->variation_id !== (int) $product['variation_id']) {
                throw new \InvalidArgumentException('The selected lot does not belong to this product and location.');
            }
        }
    }

    /**
     * Serialize stock adjustment changes with purchase/sale stock allocation.
     */
    private function lockStockAdjustmentVariations($variation_ids)
    {
        $variation_ids = array_values(array_unique(array_filter($variation_ids)));
        sort($variation_ids, SORT_NUMERIC);

        if (! empty($variation_ids)) {
            Variation::whereIn('id', $variation_ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
        }
    }

    /**
     * Return product rows
     *
     * @param  Request  $request
     */
    public function getProductRow(Request $request)
    {
        if (! auth()->user()->can('purchase.create') && ! auth()->user()->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $row_index = $request->input('row_index');
            $variation_id = $request->input('variation_id');
            $location_id = $request->input('location_id');

            $business_id = $request->session()->get('user.business_id');
            $permitted_locations = auth()->user()->permitted_locations();
            $location_query = BusinessLocation::where('business_id', $business_id)
                ->where('id', $location_id);
            if ($permitted_locations != 'all') {
                $location_query->whereIn('id', $permitted_locations);
            }
            if (! $location_query->exists()) {
                abort(404);
            }

            // Existing adjustment lines must be loadable even when their current stock is zero.
            // Only allow the quantity-check bypass for a variation already belonging to this
            // business's adjustment at the same location.
            $is_existing_adjustment_line = false;
            $transaction_id = $request->input('transaction_id');
            if ((int) $request->input('is_edit') === 1 && ! empty($transaction_id)) {
                $is_existing_adjustment_line = DB::table('transactions as t')
                    ->join('stock_adjustment_lines as sal', 'sal.transaction_id', '=', 't.id')
                    ->where('t.id', $transaction_id)
                    ->where('t.business_id', $business_id)
                    ->where('t.type', 'stock_adjustment')
                    ->where(function ($query) {
                        $query->whereNull('t.adjustment_type')
                            ->orWhere('t.adjustment_type', '!=', 'inventory');
                    })
                    ->where('t.location_id', $location_id)
                    ->where('sal.variation_id', $variation_id)
                    ->exists();
            }

            $product = $this->productUtil->getDetailsFromVariation(
                $variation_id,
                $business_id,
                $location_id,
                ! $is_existing_adjustment_line
            );

            // getDetailsFromVariation skips the stock filter when restoring an existing line.
            // Reapply the actual stock for this location for correct display and quantity limits.
            if ($is_existing_adjustment_line) {
                if ($product->product_type == 'combo') {
                    $product->qty_available = $this->productUtil->calculateComboQuantity(
                        $location_id,
                        $product->combo_variations
                    );
                } elseif ($product->enable_stock == 1) {
                    $product->qty_available = DB::table('variation_location_details')
                        ->where('variation_id', $variation_id)
                        ->where('location_id', $location_id)
                        ->value('qty_available') ?? 0;
                }
            }

            $product->formatted_qty_available = $this->productUtil->num_f($product->qty_available);
            $type = ! empty($request->input('type')) ? $request->input('type') : 'stock_adjustment';

            //Get lot number dropdown if enabled
            $lot_numbers = [];
            if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
                $lot_number_obj = $this->transactionUtil->getLotNumbersFromVariation($variation_id, $business_id, $location_id, true);
                foreach ($lot_number_obj as $lot_number) {
                    $lot_number->qty_formated = $this->productUtil->num_f($lot_number->qty_available);
                    $lot_numbers[] = $lot_number;
                }
            }
            $product->lot_numbers = $lot_numbers;

            $sub_units = $this->productUtil->getSubUnits($business_id, $product->unit_id, false, $product->id);
            if ($type == 'stock_transfer') {
                return view('stock_transfer.partials.product_table_row')
                    ->with(compact('product', 'row_index', 'sub_units'));
            } else {
                return view('stock_adjustment.partials.product_table_row')
                        ->with(compact('product', 'row_index', 'sub_units'));
            }
        }
    }

    /**
     * Sets expired purchase line as stock adjustmnet
     *
     * @param  int  $purchase_line_id
     * @return json $output
     */
    public function removeExpiredStock($purchase_line_id)
    {
        if (! auth()->user()->can('purchase.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = request()->session()->get('user.business_id');
            $permitted_locations = auth()->user()->permitted_locations();

            $purchase_line_query = PurchaseLine::where('id', $purchase_line_id)
                ->whereHas('transaction', function ($query) use ($business_id, $permitted_locations) {
                    $query->where('business_id', $business_id)
                        ->where('type', 'purchase')
                        ->where('status', 'received');

                    if ($permitted_locations != 'all') {
                        $query->whereIn('location_id', $permitted_locations);
                    }
                });

            $purchase_line = (clone $purchase_line_query)->with('transaction')->firstOrFail();

            DB::beginTransaction();

            // Coordinate the stock mutation with other writers using the variation lock.
            \App\Variation::where('id', $purchase_line->variation_id)
                ->whereHas('product', function ($query) use ($business_id) {
                    $query->where('business_id', $business_id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            $purchase_line = (clone $purchase_line_query)
                ->with('transaction')
                ->lockForUpdate()
                ->firstOrFail();

            $qty_unsold = $purchase_line->quantity - $purchase_line->quantity_sold - $purchase_line->quantity_adjusted - $purchase_line->quantity_returned - $purchase_line->mfg_quantity_used;

            if ($qty_unsold <= 0) {
                throw new \RuntimeException('This purchase line has no remaining quantity to remove.');
            }

            $final_total = $purchase_line->purchase_price_inc_tax * $qty_unsold;

            $user_id = request()->session()->get('user.id');

            //Update reference count
            $ref_count = $this->productUtil->setAndGetReferenceCount('stock_adjustment');

            $stock_adjstmt_data = [
                'type' => 'stock_adjustment',
                'business_id' => $business_id,
                'created_by' => $user_id,
                'transaction_date' => \Carbon::now()->format('Y-m-d'),
                'total_amount_recovered' => 0,
                'location_id' => $purchase_line->transaction->location_id,
                'adjustment_type' => 'expired',
                'final_total' => $final_total,
                'ref_no' => $this->productUtil->generateReferenceNumber('stock_adjustment', $ref_count),
            ];

            $stock_adjustment = Transaction::create($stock_adjstmt_data);

            $stock_adjustment_line = [
                'product_id' => $purchase_line->product_id,
                'variation_id' => $purchase_line->variation_id,
                'quantity' => $qty_unsold,
                'unit_price' => $purchase_line->purchase_price_inc_tax,
                'removed_purchase_line' => $purchase_line->id,
            ];

            $stock_adjustment->stock_adjustment_lines()->create($stock_adjustment_line);

            $this->productUtil->decreaseProductQuantity(
                $purchase_line->product_id,
                $purchase_line->variation_id,
                $purchase_line->transaction->location_id,
                $qty_unsold
            );

            $business = [
                'id' => $business_id,
                'accounting_method' => request()->session()->get('business.accounting_method'),
                'location_id' => $purchase_line->transaction->location_id,
            ];
            $this->transactionUtil->mapPurchaseSell($business, $stock_adjustment->stock_adjustment_lines, 'stock_adjustment', false, $purchase_line->id);

            DB::commit();

            return [
                'success' => 1,
                'msg' => __('lang_v1.stock_removed_successfully'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $msg = trans('messages.something_went_wrong');

            if (get_class($e) == \App\Exceptions\PurchaseSellMismatch::class) {
                $msg = $e->getMessage();
            }

            return [
                'success' => 0,
                'msg' => $msg,
            ];
        }
    }
}