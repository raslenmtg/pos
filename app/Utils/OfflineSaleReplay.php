<?php

namespace App\Utils;

use App\Business;
use App\BusinessLocation;
use App\CashRegister;
use App\CashRegisterTransaction;
use App\Contact;
use App\InvoiceScheme;
use App\Product;
use App\Transaction;
use App\Variation;
use App\VariationLocationDetails;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Replays ONE validated offline sale (see OfflineSalePayload::normalize) on the server by going through
 * the same helpers the online POS screen uses (createSellTransaction, createOrUpdateSellLines,
 * createOrUpdatePaymentLines, decreaseProductQuantity, mapPurchaseSell...), so an offline sale ends up
 * as a normal "sell" in every report, ledger and stock figure.
 *
 * Outcomes:
 *   created   the sale was saved now
 *   duplicate the same offline UUID was already saved earlier (lost response, retry, second tab):
 *             nothing is written, the existing sale is reported back, the till treats it as done
 *   rejected  the sale can never be saved as sent (unknown product, other business, unsupported feature):
 *             retrying is pointless, the till keeps it in its "rejected" list for a manager
 *   error     unexpected failure (database down...): the till keeps it queued and retries later
 *
 * Things that are real-world facts rather than errors are accepted and only flagged in `warnings`
 * (stored in transactions.offline_meta): negative stock, credit limit exceeded, total differing from the
 * till's, no cash register covering the sale. Rejecting them would lose a sale that already happened.
 */
class OfflineSaleReplay
{
    protected $transactionUtil;

    protected $productUtil;

    protected $contactUtil;

    protected $businessUtil;

    public function __construct(
        TransactionUtil $transactionUtil,
        ProductUtil $productUtil,
        ContactUtil $contactUtil,
        BusinessUtil $businessUtil
    ) {
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->contactUtil = $contactUtil;
        $this->businessUtil = $businessUtil;
    }

    /**
     * @param  array  $sale  output of OfflineSalePayload::normalize()['sale']
     * @param  mixed  $user  the authenticated user pushing the queue
     * @return array{status: string, uuid: string, transaction_id?: int, invoice_no?: string, final_total?: float, contact_due?: float, warnings: string[], errors: string[]}
     */
    public function replay(array $sale, int $business_id, $user): array
    {
        $result = ['status' => 'error', 'uuid' => $sale['uuid'], 'warnings' => [], 'errors' => []];

        try {
            $existing = $this->findExisting($business_id, $sale['uuid']);
            if ($existing) {
                return $this->duplicate($existing, $result);
            }

            $checked = $this->check($sale, $business_id, $user);
            if ($checked['errors']) {
                $result['status'] = 'rejected';
                $result['errors'] = $checked['errors'];

                return $result;
            }

            DB::beginTransaction();
            try {
                $out = $this->save($sale, $business_id, $user, $checked);
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }

            return array_merge($result, $out, ['status' => 'created']);
        } catch (QueryException $e) {
            // Two requests carrying the same sale at once: the unique index let one through.
            if ($this->isDuplicateKey($e)) {
                $existing = $this->findExisting($business_id, $sale['uuid']);
                if ($existing) {
                    return $this->duplicate($existing, $result);
                }
            }
            Log::error('offline sale replay failed', ['uuid' => $sale['uuid'], 'message' => $e->getMessage()]);
            $result['errors'][] = 'database error';

            return $result;
        } catch (\Throwable $e) {
            Log::error('offline sale replay failed', [
                'uuid' => $sale['uuid'],
                'message' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            $result['errors'][] = 'server error';

            return $result;
        }
    }

    // ------------------------------------------------------------------------------------------------
    // 1. everything that can be refused is decided BEFORE a database transaction is opened
    // ------------------------------------------------------------------------------------------------
    protected function check(array $sale, int $business_id, $user): array
    {
        $errors = [];

        $location = BusinessLocation::where('business_id', $business_id)->where('id', $sale['location_id'])->first();
        if (! $location) {
            $errors[] = 'location not found';
        } else {
            $permitted = $user->permitted_locations($business_id);
            if ($permitted !== 'all' && ! in_array($location->id, (array) $permitted)) {
                $errors[] = 'user is not allowed to sell from this location';
            }
        }

        $contact = Contact::where('business_id', $business_id)->where('id', $sale['contact_id'])->first();
        if (! $contact) {
            $errors[] = 'customer not found';
        } elseif (! in_array($contact->type, ['customer', 'both'], true)) {
            $errors[] = 'contact is not a customer';
        } elseif (! empty($contact->is_export)) {
            $errors[] = 'export customers cannot be sold to offline';
        }

        if ($sale['tax_rate_id'] !== null
            && ! DB::table('tax_rates')->where('business_id', $business_id)->where('id', $sale['tax_rate_id'])->exists()) {
            $errors[] = 'order tax rate not found';
        }

        // products: must belong to the business, be a plain single/variable product and be sellable
        $variation_ids = array_values(array_unique(array_column($sale['lines'], 'variation_id')));
        $variations = Variation::whereIn('variations.id', $variation_ids)
            ->join('products as p', 'p.id', '=', 'variations.product_id')
            ->where('p.business_id', $business_id)
            ->select('variations.id as variation_id', 'variations.product_id', 'p.name', 'p.type', 'p.enable_stock', 'p.not_for_selling', 'p.unit_id')
            ->get()
            ->keyBy('variation_id');

        $products = [];
        foreach ($sale['lines'] as $i => $line) {
            $v = $variations->get($line['variation_id']);
            $n = $i + 1;
            if (! $v || (int) $v->product_id !== (int) $line['product_id']) {
                $errors[] = "line $n: product not found";

                continue;
            }
            if (! in_array($v->type, ['single', 'variable'], true)) {
                $errors[] = "line $n: {$v->name} is a $v->type product, not supported offline";

                continue;
            }
            if (! empty($v->not_for_selling)) {
                $errors[] = "line $n: {$v->name} is not for sale";

                continue;
            }
            $products[] = [
                'product_id' => $line['product_id'],
                'variation_id' => $line['variation_id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'unit_price_inc_tax' => $line['unit_price_inc_tax'],
                'enable_stock' => (int) $v->enable_stock,
                'product_type' => $v->type,
                'product_unit_id' => $v->unit_id,
                '_name' => $v->name,
            ];
        }

        return ['errors' => $errors, 'location' => $location, 'contact' => $contact, 'products' => $products];
    }

    // ------------------------------------------------------------------------------------------------
    // 2. the write, inside one database transaction
    // ------------------------------------------------------------------------------------------------
    protected function save(array $sale, int $business_id, $user, array $checked): array
    {
        $warnings = [];
        $products = $checked['products'];
        $contact = $checked['contact'];
        $user_id = $user->id;

        // Serialise concurrent replays: getInvoiceNumber() reads then increments invoice_count without
        // any lock, so two tills syncing together could be given the same number. A row lock taken first
        // makes the second one wait for the first to commit.
        $this->lockInvoiceScheme($business_id, $sale['location_id']);

        $discount = [
            'discount_type' => $sale['discount'] ? $sale['discount']['type'] : 'fixed',
            'discount_amount' => $sale['discount'] ? $sale['discount']['amount'] : 0,
        ];
        // the real calculator, numbers already unformatted ($uf_number = false)
        $invoice_total = $this->productUtil->calculateInvoiceTotal($products, $sale['tax_rate_id'], $discount, false);

        // The till printed a ticket for $sale['final_total']. Keep that exact figure when the server agrees
        // with it; if not (tax or timbre changed since the snapshot) keep the server's, which matches the
        // lines, and flag it.
        $final_total = $sale['final_total'];
        if (abs($invoice_total['final_total'] - $sale['final_total']) > OfflineSalePayload::TOTAL_TOLERANCE) {
            $final_total = round($invoice_total['final_total'], 4);
            $warnings[] = 'total_mismatch: till '.$sale['final_total'].' / server '.$final_total;
        }

        $paid = 0.0;
        foreach ($sale['payments'] as $p) {
            $paid += $p['amount'];
        }
        $net_paid = round($paid - $sale['change_return'], 4);
        if ($net_paid > $final_total + OfflineSalePayload::TOTAL_TOLERANCE) {
            $warnings[] = 'overpaid: received '.$net_paid.' for a sale of '.$final_total;
        }

        // credit limit: informational only, the goods already left the shop
        if (! empty($contact->credit_limit) && $net_paid < $final_total) {
            $due_before = $this->transactionUtil->getContactDue($contact->id, $business_id);
            $due_after = $due_before + ($final_total - $net_paid);
            if ($due_after > $contact->credit_limit) {
                $warnings[] = 'credit_limit_exceeded: balance '.round($due_after, 3).' / limit '.$contact->credit_limit;
            }
        }

        $business = Business::find($business_id);

        $cg = $this->contactUtil->getCustomerGroup($business_id, $contact->id);

        $paid_at = date('Y-m-d H:i:s', $sale['created_at']);

        $staff_note = 'Vente hors-ligne'.($sale['local_ref'] !== '' ? ' '.$sale['local_ref'] : '');

        $input = [
            'status' => 'final',
            'location_id' => $sale['location_id'],
            'contact_id' => $contact->id,
            'customer_group_id' => (empty($cg) || empty($cg->id)) ? null : $cg->id,
            'tax_rate_id' => $sale['tax_rate_id'],
            'discount_type' => $discount['discount_type'],
            'discount_amount' => $discount['discount_amount'],
            'final_total' => $final_total,
            'transaction_date' => $paid_at,
            'is_suspend' => 0,
            'is_quotation' => 0,
            'sale_note' => $sale['note'] !== '' ? $sale['note'] : null,
            'staff_note' => $staff_note,
            'commission_agent' => ($business && $business->sales_cmsn_agnt == 'logged_in_user') ? $user_id : null,
            'selling_price_group_id' => null,
        ];

        $transaction = $this->transactionUtil->createSellTransaction($business_id, $input, $invoice_total, $user_id, false);

        // stamp the offline identity straight away so a concurrent duplicate fails on the unique index early
        Transaction::where('id', $transaction->id)->update([
            'offline_uuid' => $sale['uuid'],
            'offline_meta' => json_encode([
                'local_ref' => $sale['local_ref'],
                'till_time' => $paid_at,
                'till_total' => $sale['final_total'],
                'synced_by' => $user_id,
                'synced_at' => date('Y-m-d H:i:s'),
            ]),
        ]);

        $this->transactionUtil->createOrUpdateSellLines($transaction, $products, $sale['location_id'], false, null, [], false);

        // payments: what was handed over, then the change given back as a "return" line (same as the POS screen)
        $payment_lines = [];
        foreach ($sale['payments'] as $p) {
            $payment_lines[] = ['method' => $p['method'], 'amount' => $p['amount'], 'is_return' => 0, 'paid_on' => $paid_at];
        }
        if ($sale['change_return'] > 0) {
            $payment_lines[] = ['method' => 'cash', 'amount' => $sale['change_return'], 'is_return' => 1, 'paid_on' => $paid_at];
        }
        if ($payment_lines) {
            $this->transactionUtil->createOrUpdatePaymentLines($transaction, $payment_lines, $business_id, $user_id, false);
        }

        // stock
        foreach ($products as $p) {
            if ($p['enable_stock']) {
                $this->productUtil->decreaseProductQuantity($p['product_id'], $p['variation_id'], $sale['location_id'], $p['quantity']);
            }
        }
        $oversold = VariationLocationDetails::whereIn('variation_id', array_column($products, 'variation_id'))
            ->where('location_id', $sale['location_id'])
            ->where('qty_available', '<', 0)
            ->pluck('variation_id')
            ->all();
        if ($oversold) {
            $names = [];
            foreach ($products as $p) {
                if (in_array($p['variation_id'], $oversold)) {
                    $names[$p['variation_id']] = $p['_name'];
                }
            }
            $warnings[] = 'negative_stock: '.implode(', ', $names);
        }

        // cash register: the sale belongs to the register that was open when it was made
        if ($payment_lines) {
            $register = $this->registerFor($user_id, $sale['created_at']);
            if ($register) {
                $rows = [];
                foreach ($payment_lines as $p) {
                    $rows[] = new CashRegisterTransaction([
                        'amount' => $p['is_return'] ? -1 * $p['amount'] : $p['amount'],
                        'pay_method' => $p['method'],
                        'type' => 'credit',
                        'transaction_type' => 'sell',
                        'transaction_id' => $transaction->id,
                    ]);
                }
                $register->cash_register_transactions()->saveMany($rows);
            } else {
                $warnings[] = 'no_register: no cash register of this user covers the sale time';
            }
        }

        $transaction->payment_status = $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);

        if ($business && $business->enable_rp == 1) {
            $this->transactionUtil->updateCustomerRewardPoints($contact->id, $transaction->rp_earned, 0, 0);
        }

        // FIFO/LIFO allocation of purchase lines to the sell lines
        $business_details = $this->businessUtil->getDetails($business_id);
        $pos_settings = empty($business_details->pos_settings)
            ? $this->businessUtil->defaultPosSettings()
            : json_decode($business_details->pos_settings, true);
        $this->transactionUtil->mapPurchaseSell([
            'id' => $business_id,
            'accounting_method' => $business ? $business->accounting_method : null,
            'location_id' => $sale['location_id'],
            'pos_settings' => $pos_settings,
        ], $transaction->sell_lines, 'purchase');

        if ($warnings) {
            $meta = json_decode(Transaction::where('id', $transaction->id)->value('offline_meta'), true) ?: [];
            $meta['warnings'] = $warnings;
            Transaction::where('id', $transaction->id)->update(['offline_meta' => json_encode($meta)]);
        }

        $this->transactionUtil->activityLog($transaction, 'added', null, ['offline' => true, 'offline_uuid' => $sale['uuid']]);

        return [
            'transaction_id' => (int) $transaction->id,
            'invoice_no' => $transaction->invoice_no,
            'final_total' => (float) $transaction->final_total,
            'contact_due' => (float) $this->transactionUtil->getContactDue($contact->id, $business_id),
            'warnings' => $warnings,
        ];
    }

    // ------------------------------------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------------------------------------
    protected function findExisting(int $business_id, string $uuid)
    {
        return Transaction::where('business_id', $business_id)->where('offline_uuid', $uuid)->first();
    }

    protected function duplicate($transaction, array $result): array
    {
        $meta = json_decode($transaction->offline_meta, true) ?: [];

        return array_merge($result, [
            'status' => 'duplicate',
            'transaction_id' => (int) $transaction->id,
            'invoice_no' => $transaction->invoice_no,
            'final_total' => (float) $transaction->final_total,
            'contact_due' => (float) $this->transactionUtil->getContactDue($transaction->contact_id, $transaction->business_id),
            'warnings' => $meta['warnings'] ?? [],
        ]);
    }

    protected function isDuplicateKey(QueryException $e): bool
    {
        $code = $e->errorInfo[1] ?? null;

        return (string) $e->getCode() === '23000' && in_array($code, [1062, 19], true); // MySQL 1062, SQLite 19
    }

    /** Row lock on the invoice scheme getInvoiceNumber() will use for this location (same selection rules). */
    protected function lockInvoiceScheme(int $business_id, int $location_id): void
    {
        $scheme_id = BusinessLocation::where('business_id', $business_id)->where('id', $location_id)->value('invoice_scheme_id');
        $query = InvoiceScheme::where('business_id', $business_id);
        if (! empty($scheme_id)) {
            $query->where('id', $scheme_id);
        } else {
            $query->where('is_default', 1);
        }
        $query->lockForUpdate()->first();
    }

    /**
     * The register to book the cash into: the user's open one, otherwise the one that was open at the
     * time of the sale (the shift may have been closed since, before the till got back online).
     */
    protected function registerFor(int $user_id, int $sale_time)
    {
        $register = CashRegister::where('user_id', $user_id)->where('status', 'open')->first();
        if ($register) {
            return $register;
        }

        $at = date('Y-m-d H:i:s', $sale_time);

        return CashRegister::where('user_id', $user_id)
            ->where('created_at', '<=', $at)
            ->where(function ($q) use ($at) {
                $q->whereNull('closed_at')->orWhere('closed_at', '>=', $at);
            })
            ->orderByDesc('id')
            ->first();
    }
}
