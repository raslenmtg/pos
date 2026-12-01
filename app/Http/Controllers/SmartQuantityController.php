<?php

namespace App\\Http\\Controllers;

use App\\Services\\SmartQuantityService;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;

class SmartQuantityController extends Controller
{
    protected $smartQuantityService;

    public function __construct(SmartQuantityService $smartQuantityService)
    {
        $this->smartQuantityService = $smartQuantityService;
    }

    /**
     * Handle bulk processing of low stock alerts.
     */
    public function bulkProcess(Request $request)
    {
        if (! auth()->user()->can('purchase_order.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1|max:100',
            'items.*.variation_id' => 'required|integer|distinct|min:1',
            'items.*.quantity' => 'required|numeric|gt:0',
        ]);

        $businessId = $request->session()->get('user.business_id');
        $variationIds = collect($validated['items'])->pluck('variation_id')->all();

        $variations = DB::table('variations')
            ->join('products', 'variations.product_id', '=', 'products.id')
            ->where('products.business_id', $businessId)
            ->whereIn('variations.id', $variationIds)
            ->pluck('variations.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($variations) !== count($variationIds)) {
            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 422);
        }

        $quantities = collect($validated['items'])->keyBy('variation_id');
        $prefillItems = [];

        foreach ($variations as $variationId) {
            $variation = DB::table('variations')
                ->join('products', 'variations.product_id', '=', 'products.id')
                ->where('products.business_id', $businessId)
                ->where('variations.id', $variationId)
                ->select('products.id as product_id', 'variations.id as variation_id')
                ->first();

            $prefillItems[] = [
                'product_id' => $variation->product_id,
                'variation_id' => $variation->variation_id,
                'quantity' => $quantities[$variationId]['quantity'],
            ];
        }

        $request->session()->flash('smart_quantity_prefill_items', $prefillItems);

        return response()->json([
            'success' => true,
            'redirect_url' => route('purchase-order.create'),
        ]);
    }
}
