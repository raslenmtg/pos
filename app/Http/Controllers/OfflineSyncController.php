<?php

namespace App\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\CashRegister;
use App\Contact;
use App\Transaction;
use App\Utils\OfflineSalePayload;
use App\Utils\OfflineSaleReplay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Server side of the offline POS (public/offline-pos).
 *
 *   GET  /offline-pos-api/ping       cheap "am I really online and still logged in?" probe
 *   GET  /offline-pos-api/snapshot   what the till needs to work alone: shop data, customers, catalogue
 *   POST /offline-pos-api/sync       the queued sales, replayed one by one (idempotent)
 *
 * Snapshot is split in parts and paged by id so a big catalogue never needs one huge request.
 * Every route sits behind the normal web middleware group (session cookie, SetSessionData), so the
 * business and user always come from the session, never from the request.
 */
class OfflineSyncController extends Controller
{
    /** Sales accepted per sync request; the till sends the rest in the next call. */
    const MAX_SALES_PER_PUSH = 25;

    const CONTACTS_PAGE = 1000;

    const PRODUCTS_PAGE = 1500;

    public function ping(Request $request)
    {
        $user = auth()->user();

        return response()->json([
            'ok' => true,
            'user_id' => $user ? $user->id : null,
            'business_id' => $request->session()->get('user.business_id'),
            'server_time' => date('c'),
        ])->header('Cache-Control', 'no-store');
    }

    public function snapshot(Request $request)
    {
        $this->authorizeSelling();

        $business_id = (int) $request->session()->get('user.business_id');
        $part = $request->query('part', 'meta');

        switch ($part) {
            case 'meta':
                $data = $this->metaPart($business_id);
                break;
            case 'contacts':
                $data = $this->contactsPart($business_id, (int) $request->query('after', 0));
                break;
            case 'products':
                $location_id = (int) $request->query('location_id');
                $this->assertLocationAllowed($business_id, $location_id);
                $data = $this->productsPart($business_id, $location_id, (int) $request->query('after', 0));
                break;
            default:
                abort(422, 'unknown snapshot part');
        }

        return response()->json($data)->header('Cache-Control', 'no-store');
    }

    public function sync(Request $request)
    {
        $this->authorizeSelling();

        $business_id = (int) $request->session()->get('user.business_id');
        $user = auth()->user();
        $sales = $request->input('sales');

        if (! is_array($sales) || count($sales) === 0 || count($sales) > self::MAX_SALES_PER_PUSH) {
            return response()->json(['ok' => false, 'error' => 'send between 1 and '.self::MAX_SALES_PER_PUSH.' sales'], 422);
        }

        $replay = app(OfflineSaleReplay::class);
        $results = [];
        $contact_ids = [];

        foreach (array_values($sales) as $raw) {
            $normalized = OfflineSalePayload::normalize($raw);
            if (! $normalized['ok']) {
                $results[] = [
                    'uuid' => is_array($raw) && isset($raw['uuid']) && is_string($raw['uuid']) ? substr($raw['uuid'], 0, 36) : null,
                    'status' => 'rejected',
                    'errors' => $normalized['errors'],
                    'warnings' => [],
                ];

                continue;
            }

            $result = $replay->replay($normalized['sale'], $business_id, $user);
            $results[] = $result;
            if (in_array($result['status'], ['created', 'duplicate'], true)) {
                $contact_ids[$normalized['sale']['contact_id']] = true;
            }
        }

        // fresh balances for the customers touched, so the till shows the real figure again
        $balances = [];
        foreach (array_keys($contact_ids) as $contact_id) {
            $balances[$contact_id] = round((float) app(\App\Utils\TransactionUtil::class)->getContactDue($contact_id, $business_id), 4);
        }

        return response()->json(['ok' => true, 'results' => $results, 'balances' => $balances])
            ->header('Cache-Control', 'no-store');
    }

    // ------------------------------------------------------------------------------------------------
    // snapshot parts
    // ------------------------------------------------------------------------------------------------
    protected function metaPart(int $business_id): array
    {
        $user = auth()->user();
        $business = Business::find($business_id);

        $permitted = $user->permitted_locations($business_id);
        $locations_query = BusinessLocation::where('business_id', $business_id)->where('is_active', 1);
        if ($permitted !== 'all') {
            $locations_query->whereIn('id', (array) $permitted);
        }
        $locations = $locations_query->get()->map(function ($l) {
            return [
                'id' => (int) $l->id,
                'name' => $l->name,
                'landmark' => $l->landmark,
                'city' => $l->city,
                'state' => $l->state,
                'zip_code' => $l->zip_code,
                'country' => $l->country,
                'mobile' => $l->mobile,
                'email' => $l->email,
            ];
        })->values()->all();

        $order_tax = null;
        if (! empty($business->default_sales_tax)) {
            $tax = DB::table('tax_rates')->where('business_id', $business_id)->where('id', $business->default_sales_tax)->first();
            if ($tax) {
                $order_tax = ['id' => (int) $tax->id, 'name' => $tax->name, 'amount' => (float) $tax->amount];
            }
        }

        $register = CashRegister::where('user_id', $user->id)->where('status', 'open')->first();

        $default_customer = Contact::where('business_id', $business_id)->where('is_default', 1)->value('id');

        // features the offline till cannot honour: the screen warns the cashier instead of silently
        // selling at a different price than the online POS would
        $unsupported = [];
        if (DB::table('selling_price_groups')->where('business_id', $business_id)->whereNull('deleted_at')->exists()) {
            $unsupported[] = 'selling_price_groups';
        }
        if (DB::table('discounts')->where('business_id', $business_id)->where('is_active', 1)->exists()) {
            $unsupported[] = 'automatic_discounts';
        }

        return [
            'generated_at' => date('c'),
            'user' => ['id' => (int) $user->id, 'name' => trim($user->first_name.' '.$user->last_name)],
            'business' => [
                'id' => $business_id,
                'name' => $business->name,
                'logo' => $business->logo ? asset('uploads/business_logos/'.$business->logo) : null,
                'tax_number_1' => $business->tax_number_1 ?? null,
                'tax_label_1' => $business->tax_label_1 ?? null,
                'currency_precision' => (int) ($business->currency_precision ?? 3),
                'quantity_precision' => (int) ($business->quantity_precision ?? 2),
                'timbre' => [
                    'enabled' => (bool) $business->enable_timbre,
                    'value' => (float) ($business->timbre_value ?? 0),
                ],
                'order_tax' => $order_tax,
            ],
            'locations' => $locations,
            'register' => ['open' => (bool) $register, 'id' => $register ? (int) $register->id : null],
            'default_customer_id' => $default_customer ? (int) $default_customer : null,
            'unsupported' => $unsupported,
            'counts' => [
                'contacts' => Contact::where('business_id', $business_id)->whereIn('type', ['customer', 'both'])->where('contact_status', 'active')->count(),
            ],
        ];
    }

    protected function contactsPart(int $business_id, int $after): array
    {
        $rows = DB::table('contacts as c')
            ->leftJoin('customer_groups as cg', 'cg.id', '=', 'c.customer_group_id')
            ->where('c.business_id', $business_id)
            ->whereIn('c.type', ['customer', 'both'])
            ->where('c.contact_status', 'active')
            ->where('c.id', '>', $after)
            ->orderBy('c.id')
            ->limit(self::CONTACTS_PAGE)
            ->select(
                'c.id', 'c.name', 'c.supplier_business_name', 'c.mobile', 'c.credit_limit', 'c.is_default', 'c.is_export',
                'cg.amount as cg_amount', 'cg.price_calculation_type as cg_type'
            )
            ->get();

        $ids = $rows->pluck('id')->all();
        $dues = $this->contactDues($ids, $business_id);

        $out = [];
        foreach ($rows as $r) {
            // percentage customer groups are applied by the till; any other kind of group price is not
            $pct = 0.0;
            $ok = true;
            if (! empty($r->cg_amount)) {
                if ($r->cg_type === 'percentage' || $r->cg_type === null) {
                    $pct = (float) $r->cg_amount;
                } else {
                    $ok = false;
                }
            }
            if (! empty($r->is_export)) {
                $ok = false;
            }
            $out[] = [
                'id' => (int) $r->id,
                'name' => trim(($r->supplier_business_name ? $r->supplier_business_name.' - ' : '').$r->name, ' -'),
                'mobile' => $r->mobile,
                'credit_limit' => $r->credit_limit !== null ? (float) $r->credit_limit : null,
                'default' => (bool) $r->is_default,
                'cg_pct' => $pct,
                'offline_ok' => $ok,
                'due' => round($dues[$r->id] ?? 0.0, 4),
            ];
        }

        return [
            'items' => $out,
            'next_after' => count($rows) === self::CONTACTS_PAGE ? (int) $rows->last()->id : null,
        ];
    }

    protected function productsPart(int $business_id, int $location_id, int $after): array
    {
        $rows = DB::table('variations as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->join('product_locations as pl', function ($j) use ($location_id) {
                $j->on('pl.product_id', '=', 'p.id')->where('pl.location_id', '=', $location_id);
            })
            ->leftJoin('product_variations as pv', 'pv.id', '=', 'v.product_variation_id')
            ->leftJoin('variation_location_details as vld', function ($j) use ($location_id) {
                $j->on('vld.variation_id', '=', 'v.id')->where('vld.location_id', '=', $location_id);
            })
            ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('tax_rates as tr', 'tr.id', '=', 'p.tax')
            ->where('p.business_id', $business_id)
            ->whereIn('p.type', ['single', 'variable'])
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->whereNull('v.deleted_at')
            ->where('v.id', '>', $after)
            ->orderBy('v.id')
            ->limit(self::PRODUCTS_PAGE)
            ->select(
                'v.id as variation_id', 'v.product_id', 'p.name as product_name', 'p.type', 'p.enable_stock',
                'v.name as variation_name', 'pv.name as product_variation_name', 'v.sub_sku', 'p.sku',
                'v.default_sell_price', 'v.sell_price_inc_tax', 'vld.qty_available',
                'u.short_name as unit', 'u.allow_decimal as unit_allow_decimal', 'tr.amount as tax_rate'
            )
            ->get();

        $items = [];
        foreach ($rows as $r) {
            $name = $r->product_name;
            if ($r->type === 'variable') {
                $name .= ' - '.trim(($r->product_variation_name ?? '').' '.($r->variation_name ?? ''));
            }
            $items[] = [
                'v' => (int) $r->variation_id,
                'p' => (int) $r->product_id,
                'n' => $name,
                's' => $r->sub_sku ?: $r->sku,
                'dsp' => (float) $r->default_sell_price,
                'spit' => (float) $r->sell_price_inc_tax,
                'tax' => $r->tax_rate !== null ? (float) $r->tax_rate : 0.0,
                'es' => (int) $r->enable_stock,
                'q' => $r->enable_stock ? (float) ($r->qty_available ?? 0) : null,
                'u' => $r->unit,
                'dec' => (int) $r->unit_allow_decimal,
            ];
        }

        return [
            'items' => $items,
            'next_after' => count($rows) === self::PRODUCTS_PAGE ? (int) $rows->last()->variation_id : null,
        ];
    }

    /**
     * Same formula as Util::getContactDue(), computed for a page of contacts with two grouped queries
     * instead of two queries per contact. Keep both in step: the till shows this figure as "solde".
     */
    protected function contactDues(array $contact_ids, int $business_id): array
    {
        if (empty($contact_ids)) {
            return [];
        }

        $totals = Transaction::whereIn('contact_id', $contact_ids)
            ->where('business_id', $business_id)
            ->where('status', '!=', 'draft')
            ->whereIn('type', ['sell', 'opening_balance', 'purchase', 'sell_return', 'purchase_return', 'ledger_discount'])
            ->groupBy('contact_id')
            ->selectRaw('contact_id')
            ->selectRaw("COALESCE(SUM(IF(type = 'sell' AND status = 'final', final_total, 0)), 0) as total_invoice")
            ->selectRaw("COALESCE(SUM(IF(type = 'purchase', final_total, 0)), 0) as total_purchase")
            ->selectRaw("COALESCE(SUM(IF(type = 'sell_return', final_total, 0)), 0) as total_sell_return")
            ->selectRaw("COALESCE(SUM(IF(type = 'purchase_return', final_total, 0)), 0) as total_purchase_return")
            ->selectRaw("COALESCE(SUM(IF(type = 'opening_balance', final_total, 0)), 0) as total_opening_balance")
            ->selectRaw("COALESCE(SUM(IF(type = 'ledger_discount', final_total, 0)), 0) as total_ledger_discount")
            ->get()
            ->keyBy('contact_id');

        $pays = DB::table('transaction_payments')
            ->leftJoin('transactions as t', 'transaction_payments.transaction_id', '=', 't.id')
            ->whereIn('transaction_payments.payment_for', $contact_ids)
            ->where(function ($q) {
                $q->where('t.type', '!=', 'expense')->orWhereNull('t.type');
            })
            ->groupBy('transaction_payments.payment_for')
            ->selectRaw('transaction_payments.payment_for as contact_id')
            ->selectRaw("COALESCE(SUM(IF(t.type = 'sell' AND transaction_payments.is_return = 0, transaction_payments.amount, 0)), 0) as sell_paid")
            ->selectRaw("COALESCE(SUM(IF(t.type = 'sell' AND transaction_payments.is_return = 1, transaction_payments.amount, 0)), 0) as sell_change_return")
            ->selectRaw("COALESCE(SUM(IF(t.type = 'opening_balance' AND transaction_payments.is_return = 0, transaction_payments.amount, 0)), 0) as opening_balance_paid")
            ->selectRaw("COALESCE(SUM(IF(t.type = 'purchase' AND transaction_payments.is_return = 0, transaction_payments.amount, 0)), 0) as purchase_paid")
            ->selectRaw("COALESCE(SUM(IF(t.type = 'sell_return', transaction_payments.amount, 0)), 0) as sell_return_paid")
            ->selectRaw("COALESCE(SUM(IF(t.type = 'purchase_return', transaction_payments.amount, 0)), 0) as purchase_return_paid")
            ->selectRaw('COALESCE(SUM(IF(transaction_payments.is_advance = 1, transaction_payments.amount - COALESCE((SELECT SUM(c.amount) FROM transaction_payments c WHERE c.parent_id = transaction_payments.id), 0), 0)), 0) as unallocated_advance')
            ->get()
            ->keyBy('contact_id');

        $dues = [];
        foreach ($contact_ids as $id) {
            $t = $totals->get($id);
            $p = $pays->get($id);
            $total_invoice = $t ? $t->total_invoice - $t->total_sell_return + $t->total_opening_balance : 0;
            $total_purchase = $t ? $t->total_purchase - $t->total_purchase_return : 0;
            $ledger_discount = $t ? $t->total_ledger_discount : 0;
            $paid_customer = $p ? ($p->sell_paid - $p->sell_change_return) - $p->sell_return_paid + $p->opening_balance_paid + $p->unallocated_advance : 0;
            $paid_supplier = $p ? $p->purchase_paid - $p->purchase_return_paid : 0;
            $dues[$id] = (float) ($total_invoice + $total_purchase - $paid_customer - $paid_supplier - $ledger_discount);
        }

        return $dues;
    }

    // ------------------------------------------------------------------------------------------------
    protected function authorizeSelling(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->can('sell.create') && ! $user->can('direct_sell.access'))) {
            abort(403, 'Unauthorized action.');
        }
    }

    protected function assertLocationAllowed(int $business_id, int $location_id): void
    {
        $exists = BusinessLocation::where('business_id', $business_id)->where('id', $location_id)->exists();
        $permitted = auth()->user()->permitted_locations($business_id);
        if (! $exists || ($permitted !== 'all' && ! in_array($location_id, (array) $permitted))) {
            abort(403, 'Unauthorized location.');
        }
    }
}
