<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\MfgRecipe;
use App\MfgWorkOrder;
use App\TransactionSellLinesPurchaseLines;
use App\Services\ManufacturingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManufactureController extends Controller
{
    protected $manufacturingService;

    public function __construct(ManufacturingService $manufacturingService)
    {
        $this->manufacturingService = $manufacturingService;
    }

    public function index(Request $request)
    {
        if (! auth()->user()->can('purchase.view') && ! auth()->user()->can('view_own_purchase') && ! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $query = MfgWorkOrder::where('business_id', $business_id)
            ->with(['recipe.finishedVariation', 'location'])
            ->latest('id');

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $query->whereIn('location_id', $permitted_locations);
        }

        if (! auth()->user()->can('purchase.view') && auth()->user()->can('view_own_purchase')) {
            $query->where('created_by', $request->session()->get('user.id'));
        }

        $work_orders = $query->paginate(20);

        return view('manufacture.work_orders.index', compact('work_orders'));
    }

    public function create(Request $request)
    {
        if (! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $recipes = MfgRecipe::where('business_id', $business_id)
            ->where('is_active', 1)
            ->with('finishedVariation')
            ->orderBy('name')
            ->get();

        return view('manufacture.work_orders.create', compact('business_locations', 'recipes'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'recipe_id' => 'required|integer',
            'location_id' => 'required|integer',
            'planned_output_qty' => 'required|numeric|min:0.0001',
            'overhead_cost' => 'nullable|numeric|min:0',
            'wastage_cost' => 'nullable|numeric|min:0',
        ]);

        $business_id = $request->session()->get('user.business_id');

        $location = BusinessLocation::where('business_id', $business_id)
            ->findOrFail($request->input('location_id'));

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all' && ! in_array($location->id, $permitted_locations)) {
            abort(403, 'Unauthorized location.');
        }

        $created = DB::transaction(function () use ($request, $business_id, $location) {
            // Serialize work-order creation with recipe updates/deletion.
            $recipe = MfgRecipe::where('business_id', $business_id)
                ->where('is_active', 1)
                ->with(['ingredients', 'finishedVariation'])
                ->lockForUpdate()
                ->findOrFail($request->input('recipe_id'));

            if ($recipe->ingredients->isEmpty()) {
                return false;
            }

            $planned_output_qty = (float) $request->input('planned_output_qty');
            $ratio = $planned_output_qty / max((float) $recipe->yield_quantity, 0.0001);

            $work_order = MfgWorkOrder::create([
                'business_id' => $business_id,
                'location_id' => $location->id,
                'recipe_id' => $recipe->id,
                'ref_no' => null,
                'status' => 'draft',
                'started_at' => now(),
                'planned_output_qty' => $planned_output_qty,
                'produced_output_qty' => 0,
                'overhead_cost' => $request->input('overhead_cost', 0),
                'wastage_cost' => $request->input('wastage_cost', 0),
                'notes' => $request->input('notes'),
                'created_by' => $request->session()->get('user.id'),
            ]);

            // Use the generated primary key as the sequence component so
            // simultaneous work-order creations cannot receive the same ref.
            $work_order->update([
                'ref_no' => 'OF-' . now()->format('Ymd') . '-' . str_pad((string) $work_order->id, 4, '0', STR_PAD_LEFT),
            ]);

            $ingredients = [];
            foreach ($recipe->ingredients as $ingredient) {
                $base_qty = (float) $ingredient->quantity_per_batch * $ratio;
                $required_qty = $base_qty + ($base_qty * ((float) $ingredient->wastage_percent / 100));
                $ingredients[] = [
                    'product_id' => $ingredient->product_id,
                    'variation_id' => $ingredient->variation_id,
                    'quantity_per_batch' => $ingredient->quantity_per_batch,
                    'required_quantity' => $required_qty,
                    'wastage_percent' => $ingredient->wastage_percent,
                    'consumed_quantity' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $work_order->ingredients()->createMany($ingredients);

            return true;
        });

        if (! $created) {
            return back()->withInput()->with('status', [
                'success' => 0,
                'msg' => __('manufacture.recipe_has_no_ingredients'),
            ]);
        }

        return redirect()->route('manufacture.index')->with('status', [
            'success' => 1,
            'msg' => __('manufacture.work_order_created_successfully'),
        ]);
    }

    public function show(Request $request, $id)
    {
        if (! auth()->user()->can('purchase.view') && ! auth()->user()->can('view_own_purchase') && ! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $work_order_query = MfgWorkOrder::where('business_id', $business_id)
            ->with(['recipe.finishedVariation', 'ingredients.variation.product', 'location', 'consumptionTransaction', 'productionTransaction']);

        if (! auth()->user()->can('purchase.view') && auth()->user()->can('view_own_purchase')) {
            $work_order_query->where('created_by', $request->session()->get('user.id'));
        }

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $work_order_query->whereIn('location_id', $permitted_locations);
        }

        $work_order = $work_order_query->findOrFail($id);

        return view('manufacture.work_orders.show', compact('work_order'));
    }

    public function complete(Request $request, $id)
    {
        if (! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $work_order_query = MfgWorkOrder::where('business_id', $business_id)
            ->with(['recipe.finishedVariation', 'ingredients']);

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $work_order_query->whereIn('location_id', $permitted_locations);
        }

        $work_order = $work_order_query->findOrFail($id);

        if ($work_order->status !== 'draft') {
            return back()->with('status', [
                'success' => 0,
                'msg' => __('manufacture.only_draft_can_be_completed'),
            ]);
        }

        $result = $this->manufacturingService->completeWorkOrder(
            $work_order,
            $request->session()->get('user.id'),
            $request->session()->get('business.accounting_method')
        );

        return redirect()->route('manufacture.show', $work_order->id)->with('status', $result);
    }

    public function destroy(Request $request, $id)
    {
        if (! auth()->user()->can('purchase.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $deleted = DB::transaction(function () use ($business_id, $id) {
            // Completion locks the same work-order row before changing status.
            // Deletion must use that lock and re-check status inside its transaction.
            $work_order_query = MfgWorkOrder::where('business_id', $business_id);

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $work_order_query->whereIn('location_id', $permitted_locations);
            }

            $work_order = $work_order_query
                ->lockForUpdate()
                ->findOrFail($id);

            if ($work_order->status !== 'draft') {
                return false;
            }

            $work_order->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('status', [
                'success' => 0,
                'msg' => __('manufacture.only_draft_can_be_deleted'),
            ]);
        }

        return redirect()->route('manufacture.index')->with('status', [
            'success' => 1,
            'msg' => __('manufacture.work_order_deleted_successfully'),
        ]);
    }

    public function report(Request $request)
    {
        if (! auth()->user()->can('purchase.view') && ! auth()->user()->can('view_own_purchase') && ! auth()->user()->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $query = MfgWorkOrder::where('business_id', $business_id)
            ->with(['recipe.finishedVariation', 'location'])
            ->where('status', 'completed')
            ->latest('completed_at');

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $query->whereIn('location_id', $permitted_locations);
        }

        if (! auth()->user()->can('purchase.view') && auth()->user()->can('view_own_purchase')) {
            $query->where('created_by', $request->session()->get('user.id'));
        }

        $work_orders = $query->paginate(20);
        $summary_query = MfgWorkOrder::where('business_id', $business_id)
            ->where('status', 'completed');

        if ($permitted_locations != 'all') {
            $summary_query->whereIn('location_id', $permitted_locations);
        }

        $summary = $summary_query
            ->select(
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('COALESCE(SUM(produced_output_qty),0) as total_output_qty'),
                DB::raw('COALESCE(SUM(total_ingredient_cost),0) as total_ingredient_cost'),
                DB::raw('COALESCE(SUM(overhead_cost),0) as total_overhead_cost'),
                DB::raw('COALESCE(SUM(wastage_cost),0) as total_wastage_cost'),
                DB::raw('COALESCE(SUM(total_cost),0) as total_cost')
            )
            ->first();

        // mapping traceability metric (how much ingredient consumption was mapped to purchase lines).
        $mapped_rows_query = TransactionSellLinesPurchaseLines::join('transaction_sell_lines as tsl', 'transaction_sell_lines_purchase_lines.sell_line_id', '=', 'tsl.id')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('mfg_work_orders as wo', 't.id', '=', 'wo.consumption_transaction_id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'production_sell')
            ->where(function ($mapping_query) {
                $mapping_query->where('transaction_sell_lines_purchase_lines.purchase_line_id', '>', 0)
                    ->orWhereNotNull('transaction_sell_lines_purchase_lines.source_stock_surplus_layer_id');
            });

        if ($permitted_locations != 'all') {
            $mapped_rows_query->whereIn('wo.location_id', $permitted_locations);
        }

        if (! auth()->user()->can('purchase.view') && auth()->user()->can('view_own_purchase')) {
            $mapped_rows_query->where('wo.created_by', $request->session()->get('user.id'));
        }

        $mapped_rows = $mapped_rows_query->count();

        return view('manufacture.work_orders.report', compact('work_orders', 'summary', 'mapped_rows'));
    }


}

