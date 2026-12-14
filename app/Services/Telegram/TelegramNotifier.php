<?php

namespace App\Services\Telegram;

use App\Business;
use App\Contact;
use App\Transaction;
use App\TransactionPayment;
use App\User;
use App\Utils\Util;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Builds and sends the Telegram notifications of a business.
 *
 * Rules every public method follows:
 *  - call it AFTER the database transaction is committed, so nobody is told about something that was rolled back;
 *  - it NEVER throws (a Telegram problem must not break a sale, a payment or a stock operation);
 *  - the target is the Telegram chat saved in business.common_settings['telegram'] (one chat per business),
 *    and only for the events the business left enabled;
 *  - messages are collected and sent once the HTTP response has been returned, so the POS never waits on Telegram.
 */
class TelegramNotifier
{
    protected $businesses = [];

    // ---------------------------------------------------------------------
    // 1 + 3. New credit sale / large sale
    // ---------------------------------------------------------------------

    public function saleCreated(int $transactionId): void
    {
        $this->safely('saleCreated', function () use ($transactionId) {
            $t = Transaction::find($transactionId);
            if (! $this->isFinalSale($t)) {
                return;
            }

            $this->notifyNewSale($t);
            $this->checkStockOfTransaction($t);
        });
    }

    protected function notifyNewSale(Transaction $t): void
    {
        $business = $this->business($t->business_id);
        $paid = $this->paidAmount($t->id);
        $remaining = max(0, (float) $t->final_total - $paid);

        // Credit sale: something is still owed.
        if ($remaining > 0.0005) {
            $recipients = $this->recipients('credit_sale', $t->business_id);
            if (! empty($recipients)) {
                $lines = [
                    '🧾 <b>Nouvelle vente à crédit</b>',
                    'Client : '.$this->h($this->contactName($t->contact_id)),
                    'Facture : '.$this->h($this->invoiceNo($t)),
                    'Total : '.$this->money($t->final_total, $business),
                    'Payé : '.$this->money($paid, $business),
                    'Reste à payer : <b>'.$this->money($remaining, $business).'</b>',
                ];

                $due = $this->contactDue($t->contact_id, $t->business_id);
                if ($due !== null && ! $this->isWalkIn($t->contact_id)) {
                    $lines[] = 'Solde client : '.$this->money($due, $business);
                }

                $lines[] = 'Magasin : '.$this->h($this->locationName($t->location_id));
                $lines[] = 'Par : '.$this->h($this->userName($t->created_by));
                $lines[] = $this->now($business);

                $this->sendAll($recipients, implode("\n", $lines));
            }
        }

        // Large sale: total reached the threshold each user configured.
        $recipients = array_filter(
            $this->recipients('large_sale', $t->business_id),
            function ($r) use ($t) {
                return $r['threshold'] !== null && $r['threshold'] > 0 && (float) $t->final_total >= $r['threshold'];
            }
        );

        if (! empty($recipients)) {
            $lines = [
                '💎 <b>Grosse vente</b>',
                'Client : '.$this->h($this->contactName($t->contact_id)),
                'Facture : '.$this->h($this->invoiceNo($t)),
                'Total : <b>'.$this->money($t->final_total, $business).'</b>',
                'Payé : '.$this->money($paid, $business).($remaining > 0.0005 ? ' — reste '.$this->money($remaining, $business) : ' (soldée)'),
                '',
                $this->formatSaleLines($this->saleLines($t->id), $business, true),
                '',
                'Magasin : '.$this->h($this->locationName($t->location_id)),
                'Par : '.$this->h($this->userName($t->created_by)),
                $this->now($business),
            ];

            $this->sendAll($recipients, implode("\n", $lines));
        }
    }

    // ---------------------------------------------------------------------
    // 4. Sale updated / deleted
    // ---------------------------------------------------------------------

    /**
     * @param  array  $before  ['final_total' => .., 'status' => ..] taken from the sale BEFORE the update
     */
    public function saleUpdated(array $before, int $transactionId, ?int $userId): void
    {
        $this->safely('saleUpdated', function () use ($before, $transactionId, $userId) {
            $t = Transaction::find($transactionId);
            if (empty($t) || $t->type !== 'sell') {
                return;
            }

            $wasFinal = ($before['status'] ?? null) === 'final';

            // A draft/quotation finalised from the edit screen is a new sale, not a modification.
            if (! $wasFinal) {
                if ($t->status === 'final' && empty($t->is_suspend)) {
                    $this->notifyNewSale($t);
                    $this->checkStockOfTransaction($t);
                }

                return;
            }

            if ($t->status !== 'final') {
                return;
            }

            $recipients = $this->recipients('sale_changed', $t->business_id);
            if (! empty($recipients)) {
                $business = $this->business($t->business_id);
                $old = (float) ($before['final_total'] ?? 0);
                $new = (float) $t->final_total;

                $total = abs($old - $new) < 0.0005
                    ? 'Montant : '.$this->money($new, $business).' (inchangé)'
                    : 'Montant : '.$this->money($old, $business).' → <b>'.$this->money($new, $business).'</b>';

                $this->sendAll($recipients, implode("\n", [
                    '✏️ <b>Vente modifiée</b>',
                    'Facture : '.$this->h($this->invoiceNo($t)),
                    'Client : '.$this->h($this->contactName($t->contact_id)),
                    $total,
                    'Modifiée par : '.$this->h($this->userName($userId)),
                    $this->now($business),
                ]));
            }
        });
    }

    /**
     * Capture what the notification needs BEFORE the sale is deleted.
     */
    public function snapshotSale(int $transactionId, int $businessId): ?array
    {
        try {
            $t = Transaction::where('id', $transactionId)->where('business_id', $businessId)->first();
            if (! $this->isFinalSale($t)) {
                return null;
            }

            return [
                'business_id' => (int) $t->business_id,
                'location_id' => $t->location_id,
                'created_by' => $t->created_by,
                'invoice_no' => $this->invoiceNo($t),
                'final_total' => (float) $t->final_total,
                'contact_name' => $this->contactName($t->contact_id),
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram snapshotSale failed: '.$e->getMessage());

            return null;
        }
    }

    public function saleDeleted(?array $snapshot, ?int $userId): void
    {
        if (empty($snapshot)) {
            return;
        }

        $this->safely('saleDeleted', function () use ($snapshot, $userId) {
            $recipients = $this->recipients('sale_changed', $snapshot['business_id']);
            if (empty($recipients)) {
                return;
            }

            $business = $this->business($snapshot['business_id']);

            $this->sendAll($recipients, implode("\n", [
                '🗑️ <b>Vente supprimée</b>',
                'Facture : '.$this->h($snapshot['invoice_no']),
                'Client : '.$this->h($snapshot['contact_name']),
                'Montant : <b>'.$this->money($snapshot['final_total'], $business).'</b>',
                'Supprimée par : '.$this->h($this->userName($userId)),
                $this->now($business),
            ]));
        });
    }

    // ---------------------------------------------------------------------
    // 2. Customer payment received / ledger discount
    // ---------------------------------------------------------------------

    /**
     * Payment added on one invoice (payment screen of a sale).
     */
    public function transactionPaymentAdded(int $paymentId): void
    {
        $this->safely('transactionPaymentAdded', function () use ($paymentId) {
            $p = TransactionPayment::find($paymentId);
            if (empty($p) || empty($p->transaction_id)) {
                return;
            }

            $t = Transaction::find($p->transaction_id);
            if (empty($t) || $t->type !== 'sell') {
                return;
            }

            $this->notifyPayment($t->business_id, $t->contact_id, $p, $this->invoiceNo($t), $t->location_id);
        });
    }

    /**
     * Payment received from a customer on the contact screen / POS "pay due" (spread over unpaid invoices).
     */
    public function contactPaymentAdded(int $paymentId): void
    {
        $this->safely('contactPaymentAdded', function () use ($paymentId) {
            $p = TransactionPayment::find($paymentId);
            if (empty($p) || $p->payment_type === 'debit') {
                return;
            }

            $contact = Contact::find($p->payment_for);
            if (empty($contact) || ! in_array($contact->type, ['customer', 'both'], true)) {
                return;
            }

            $this->notifyPayment($contact->business_id, $contact->id, $p, null, null);
        });
    }

    protected function notifyPayment(int $businessId, $contactId, TransactionPayment $p, ?string $invoiceNo, $locationId): void
    {
        // Paying from the advance balance or refunding the customer is not money received.
        if ($p->method === 'advance' || ! empty($p->is_return)) {
            return;
        }

        $recipients = $this->recipients('payment_received', $businessId);
        if (empty($recipients)) {
            return;
        }

        $business = $this->business($businessId);

        $lines = [
            '💰 <b>Paiement client reçu</b>',
            'Client : '.$this->h($this->contactName($contactId)),
            'Montant reçu : <b>'.$this->money($p->amount, $business).'</b>',
            'Mode de paiement : '.$this->h($this->paymentMethodLabel($p->method, $businessId)),
        ];

        if (! empty($invoiceNo)) {
            $lines[] = 'Facture : '.$this->h($invoiceNo);
        }

        $reference = $p->transaction_no ?: ($p->cheque_number ?: null);
        if (! empty($reference)) {
            $lines[] = 'N° : '.$this->h($reference);
        }

        if (! empty($p->due_date)) {
            $lines[] = 'Échéance : '.$this->h(date('d/m/Y', strtotime((string) $p->due_date)));
        }

        $lines[] = $this->balanceLine($contactId, $businessId, $business);
        $lines[] = 'Par : '.$this->h($this->userName($p->created_by));
        $lines[] = $this->now($business);

        $this->sendAll($recipients, implode("\n", array_filter($lines, function ($l) {
            return $l !== null;
        })));
    }

    public function ledgerDiscountAdded(int $transactionId): void
    {
        $this->safely('ledgerDiscountAdded', function () use ($transactionId) {
            $t = Transaction::find($transactionId);
            if (empty($t) || $t->type !== 'ledger_discount' || $t->sub_type !== 'sell_discount') {
                return;
            }

            $recipients = $this->recipients('payment_received', $t->business_id);
            if (empty($recipients)) {
                return;
            }

            $business = $this->business($t->business_id);

            $lines = [
                '🏷️ <b>Remise sur solde client</b>',
                'Client : '.$this->h($this->contactName($t->contact_id)),
                'Montant de la remise : <b>'.$this->money($t->final_total, $business).'</b>',
            ];

            if (! empty($t->additional_notes)) {
                $lines[] = 'Note : '.$this->h(mb_substr((string) $t->additional_notes, 0, 200));
            }

            $lines[] = $this->balanceLine($t->contact_id, $t->business_id, $business);
            $lines[] = 'Par : '.$this->h($this->userName($t->created_by));
            $lines[] = $this->now($business);

            $this->sendAll($recipients, implode("\n", $lines));
        });
    }

    // ---------------------------------------------------------------------
    // 5. Customer return
    // ---------------------------------------------------------------------

    public function sellReturnSaved(int $returnId, bool $isNew): void
    {
        $this->safely('sellReturnSaved', function () use ($returnId, $isNew) {
            $r = Transaction::find($returnId);
            if (empty($r) || $r->type !== 'sell_return') {
                return;
            }

            $recipients = $this->recipients('customer_return', $r->business_id);
            if (empty($recipients)) {
                return;
            }

            $business = $this->business($r->business_id);
            $parent = Transaction::find($r->return_parent_id);

            $returned = DB::table('transaction_sell_lines as tsl')
                ->join('products as p', 'p.id', '=', 'tsl.product_id')
                ->leftJoin('variations as v', 'v.id', '=', 'tsl.variation_id')
                ->where('tsl.transaction_id', $r->return_parent_id)
                ->where('tsl.quantity_returned', '>', 0)
                ->orderBy('tsl.id')
                ->select('p.name as product_name', 'p.sku as product_sku', 'v.name as variation_name', 'v.sub_sku', 'tsl.quantity_returned as quantity')
                ->get()
                ->all();

            $refunded = (float) TransactionPayment::where('transaction_id', $r->id)->sum('amount');

            $lines = [
                '↩️ <b>Retour client'.($isNew ? '' : ' (mis à jour)').'</b>',
                'Client : '.$this->h($this->contactName($r->contact_id)),
            ];

            if (! empty($parent)) {
                $lines[] = 'Facture d\'origine : '.$this->h($this->invoiceNo($parent));
            }

            $lines[] = 'Avoir / retour : '.$this->h($this->invoiceNo($r));
            $lines[] = '';
            $lines[] = 'Produits retournés :';
            $lines[] = $this->formatQtyLines($returned, 12);
            $lines[] = '';
            $lines[] = 'Montant du retour : <b>'.$this->money($r->final_total, $business).'</b>';

            if ($refunded > 0.0005) {
                $lines[] = 'Déjà remboursé : '.$this->money($refunded, $business);
            }

            $lines[] = 'Par : '.$this->h($this->userName($r->created_by));
            $lines[] = $this->now($business);

            $this->sendAll($recipients, implode("\n", $lines));
        });
    }

    // ---------------------------------------------------------------------
    // 8. Inventory adjustment (stock_adjustment with adjustment_type = inventory)
    // ---------------------------------------------------------------------

    public function inventoryAdjusted(int $transactionId, bool $isUpdate = false): void
    {
        $this->safely('inventoryAdjusted', function () use ($transactionId, $isUpdate) {
            $t = Transaction::find($transactionId);
            if (empty($t) || $t->type !== 'stock_adjustment' || $t->adjustment_type !== 'inventory') {
                return;
            }

            // Only the quantity REMOVED matters here (positive adjustment quantity = stock taken out).
            $removed = DB::table('stock_adjustment_lines as sal')
                ->join('products as p', 'p.id', '=', 'sal.product_id')
                ->leftJoin('variations as v', 'v.id', '=', 'sal.variation_id')
                ->where('sal.transaction_id', $t->id)
                ->where('sal.quantity', '>', 0)
                ->orderBy('sal.id')
                ->select('sal.variation_id', 'p.name as product_name', 'p.sku as product_sku', 'v.name as variation_name', 'v.sub_sku', 'sal.quantity')
                ->get()
                ->all();

            if (empty($removed)) {
                return;
            }

            $recipients = $this->recipients('inventory_adjustment', $t->business_id);
            if (! empty($recipients)) {
                $business = $this->business($t->business_id);

                $lines = [
                    '📉 <b>Ajustement d\'inventaire'.($isUpdate ? ' (mis à jour)' : '').'</b>',
                    'Magasin : '.$this->h($this->locationName($t->location_id)),
                    'Réf : '.$this->h($t->ref_no ?: '#'.$t->id),
                    '',
                    'Quantités retirées :',
                    $this->formatQtyLines($removed, 25, '−'),
                ];

                if ((float) $t->final_total > 0.0005) {
                    $lines[] = '';
                    $lines[] = 'Valeur estimée : '.$this->money($t->final_total, $business);
                }

                $lines[] = 'Par : '.$this->h($this->userName($t->created_by));
                $lines[] = $this->now($business);

                $this->sendAll($recipients, implode("\n", $lines));
            }

            $this->checkStock($t->business_id, $this->quantitiesByVariation($removed), (int) $t->location_id);
        });
    }

    // ---------------------------------------------------------------------
    // 9. Stock transfer
    // ---------------------------------------------------------------------

    public function stockTransferCreated(int $sellTransferId): void
    {
        $this->safely('stockTransferCreated', function () use ($sellTransferId) {
            $s = Transaction::find($sellTransferId);
            if (empty($s) || $s->type !== 'sell_transfer') {
                return;
            }

            $destination = Transaction::where('transfer_parent_id', $s->id)->where('type', 'purchase_transfer')->first();
            $recipients = $this->recipients('stock_transfer', $s->business_id);
            $lines = $this->saleLines($s->id);

            if (! empty($recipients)) {
                $business = $this->business($s->business_id);

                $statuses = ['final' => 'Terminé', 'pending' => 'En attente', 'in_transit' => 'En transit'];

                $this->sendAll($recipients, implode("\n", [
                    '🔁 <b>Transfert de stock</b>',
                    'De : '.$this->h($this->locationName($s->location_id)),
                    'Vers : '.$this->h($this->locationName(optional($destination)->location_id)),
                    'Réf : '.$this->h($s->ref_no ?: '#'.$s->id),
                    'Statut : '.$this->h($statuses[$s->status] ?? $s->status),
                    '',
                    'Quantités transférées :',
                    $this->formatQtyLines($lines, 25),
                    '',
                    'Par : '.$this->h($this->userName($s->created_by)),
                    $this->now($business),
                ]));
            }

            // Stock only moves when the transfer is completed.
            if ($s->status === 'final') {
                $this->checkStock($s->business_id, $this->quantitiesByVariation($lines), (int) $s->location_id);
            }
        });
    }

    // ---------------------------------------------------------------------
    // 10. Online order from the storefront
    // ---------------------------------------------------------------------

    public function onlineOrderPlaced(int $transactionId): void
    {
        $this->safely('onlineOrderPlaced', function () use ($transactionId) {
            $t = Transaction::find($transactionId);
            if (empty($t) || $t->status !== 'online') {
                return;
            }

            $recipients = $this->recipients('online_order', $t->business_id);
            if (empty($recipients)) {
                return;
            }

            $business = $this->business($t->business_id);
            $info = json_decode((string) $t->additional_notes, true);
            $info = is_array($info) ? $info : [];

            $this->sendAll($recipients, implode("\n", [
                '🛒 <b>Nouvelle commande en ligne</b>',
                'Réf : '.$this->h($t->ref_no),
                'Client : '.$this->h(mb_substr((string) ($info['customer_name'] ?? '—'), 0, 120)),
                'Téléphone : '.$this->h(mb_substr((string) ($info['customer_phone'] ?? '—'), 0, 40)),
                'Adresse : '.$this->h(mb_substr((string) ($info['customer_address'] ?? '—'), 0, 300)),
                '',
                $this->formatSaleLines($this->saleLines($t->id), $business, true),
                '',
                'Total : <b>'.$this->money($t->final_total, $business).'</b>',
                $this->now($business),
            ]));
        });
    }

    // ---------------------------------------------------------------------
    // 6 + 7. Low stock / out of stock
    // ---------------------------------------------------------------------

    /**
     * Re-check stock of every product of a transaction (sale, stock adjustment, transfer, online order).
     */
    public function stockLevelsForTransaction(int $transactionId): void
    {
        $this->safely('stockLevelsForTransaction', function () use ($transactionId) {
            $t = Transaction::find($transactionId);
            if (! empty($t)) {
                $this->checkStockOfTransaction($t);
            }
        });
    }

    protected function checkStockOfTransaction(Transaction $t): void
    {
        $removed = [];

        if (($t->type === 'sell' && $t->status === 'final') || ($t->type === 'sell_transfer' && $t->status === 'final')) {
            $removed = DB::table('transaction_sell_lines')
                ->where('transaction_id', $t->id)
                ->selectRaw('variation_id, SUM(quantity) as quantity')
                ->groupBy('variation_id')
                ->get();
        } elseif ($t->type === 'stock_adjustment') {
            $removed = DB::table('stock_adjustment_lines')
                ->where('transaction_id', $t->id)
                ->selectRaw('variation_id, SUM(quantity) as quantity')
                ->groupBy('variation_id')
                ->get();
        }

        $this->checkStock($t->business_id, $this->quantitiesByVariation($removed), (int) $t->location_id);
    }

    /**
     * @param  iterable  $rows  objects with variation_id and quantity
     * @return array variation_id => quantity taken out of stock by the operation
     */
    protected function quantitiesByVariation($rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if ((float) $row->quantity > 0) {
                $out[(int) $row->variation_id] = ($out[(int) $row->variation_id] ?? 0) + (float) $row->quantity;
            }
        }

        return $out;
    }

    /**
     * Alert only when the operation made a product CROSS a limit: the quantity before the operation
     * (current + quantity removed) was above it and the current quantity is at or under it.
     * Selling a product that was already low therefore sends nothing more.
     *
     * @param  array  $removed  variation_id => quantity removed by the operation at this location
     */
    protected function checkStock(int $businessId, array $removed, int $locationId): void
    {
        $removed = array_slice($removed, 0, 500, true);
        if (empty($removed) || empty($locationId)) {
            return;
        }

        $lowRecipients = $this->recipients('low_stock', $businessId);
        $outRecipients = $this->recipients('out_of_stock', $businessId);
        if (empty($lowRecipients) && empty($outRecipients)) {
            return;
        }

        $rows = DB::table('variation_location_details as vld')
            ->join('products as p', 'p.id', '=', 'vld.product_id')
            ->join('variations as v', 'v.id', '=', 'vld.variation_id')
            ->join('business_locations as bl', 'bl.id', '=', 'vld.location_id')
            ->where('p.business_id', $businessId)
            ->where('p.enable_stock', 1)
            ->where('vld.location_id', $locationId)
            ->whereIn('vld.variation_id', array_keys($removed))
            ->select(
                'vld.variation_id',
                'vld.qty_available',
                'p.name as product_name',
                'p.sku as product_sku',
                'p.alert_quantity',
                'v.name as variation_name',
                'v.sub_sku',
                'bl.name as location_name'
            )
            ->get();

        $low = [];
        $out = [];

        foreach ($rows as $row) {
            $qty = (float) $row->qty_available;
            $before = $qty + $removed[(int) $row->variation_id];
            $alert = ($row->alert_quantity === null || $row->alert_quantity === '') ? null : (float) $row->alert_quantity;

            if ($qty <= 0 && $before > 0) {
                $out[] = $row;
            } elseif ($alert !== null && $qty > 0 && $qty <= $alert && $before > $alert) {
                $low[] = $row;
            }
        }

        $this->sendStockAlerts('out', $out, $outRecipients);
        $this->sendStockAlerts('low', $low, $lowRecipients);
    }

    protected function sendStockAlerts(string $kind, array $rows, array $recipients): void
    {
        if (empty($rows) || empty($recipients)) {
            return;
        }

        $title = $kind === 'out' ? '⛔ <b>Rupture de stock</b>' : '⚠️ <b>Stock bas</b>';

        // A few products: one message each. A big movement (inventory, big sale): one grouped message.
        if (count($rows) <= 3) {
            foreach ($rows as $row) {
                $lines = [
                    $title,
                    'Produit : '.$this->h($this->productLabel($row)),
                    'SKU : '.$this->h($row->sub_sku ?: $row->product_sku),
                ];

                if ($kind === 'low') {
                    $lines[] = 'Quantité disponible : <b>'.$this->qty($row->qty_available).'</b> (seuil '.$this->qty($row->alert_quantity).')';
                }

                $lines[] = 'Magasin : '.$this->h($row->location_name);

                $this->sendAll($recipients, implode("\n", $lines));
            }

            return;
        }

        $lines = [$title.' — '.count($rows).' produits', 'Magasin : '.$this->h($rows[0]->location_name), ''];
        foreach (array_slice($rows, 0, 20) as $row) {
            $lines[] = '• '.$this->h($this->productLabel($row)).' ('.$this->h($row->sub_sku ?: $row->product_sku).')'
                .($kind === 'low' ? ' : '.$this->qty($row->qty_available) : '');
        }
        if (count($rows) > 20) {
            $lines[] = '… et '.(count($rows) - 20).' autres';
        }

        $this->sendAll($recipients, implode("\n", $lines));
    }

    // ---------------------------------------------------------------------
    // Recipients and sending
    // ---------------------------------------------------------------------

    /**
     * The Telegram chat of the business if it is linked and the event is enabled.
     *
     * @return array [] or [['business_id' => int, 'chat_id' => string, 'threshold' => ?float]]
     */
    protected function recipients(string $eventKey, int $businessId): array
    {
        $event = config('telegram_notifications.events.'.$eventKey);
        $business = $this->business($businessId);
        $telegram = ($business && is_array($business->common_settings)) ? ($business->common_settings['telegram'] ?? []) : [];

        if (empty($event) || empty($telegram['chat_id'])) {
            return [];
        }

        $setting = $telegram['events'][$eventKey] ?? null;
        $enabled = $setting !== null ? ! empty($setting['enabled']) : ! empty($event['default']);
        if (! $enabled) {
            return [];
        }

        $threshold = (is_array($setting) && isset($setting['threshold']) && $setting['threshold'] !== '') ? (float) $setting['threshold'] : null;

        return [['business_id' => $businessId, 'chat_id' => (string) $telegram['chat_id'], 'threshold' => $threshold]];
    }

    /** @var array messages waiting for the end of the request */
    protected static $outbox = [];

    protected static $flushRegistered = false;

    protected function sendAll(array $recipients, string $text): void
    {
        $text = $this->clip($text);

        foreach ($recipients as $recipient) {
            static::$outbox[] = [$recipient['business_id'], $recipient['chat_id'], $text];
        }

        if (! static::$flushRegistered && ! empty(static::$outbox)) {
            static::$flushRegistered = true;
            app()->terminating(function () {
                app(static::class)->flush();
            });
        }
    }

    /**
     * Send the collected messages: one per second per chat (Telegram's limit), one retry on 429.
     * A chat that blocked the bot (403) is unlinked.
     */
    public function flush(): void
    {
        $messages = static::$outbox;
        static::$outbox = [];
        static::$flushRegistered = false;

        $client = app(TelegramClient::class);
        $first = true;

        foreach ($messages as [$businessId, $chatId, $text]) {
            try {
                if (! $first) {
                    sleep(1);
                }
                $first = false;

                $result = $client->sendMessage($chatId, $text);

                if (! $result['ok'] && stripos((string) $result['description'], 'parse entities') !== false) {
                    $result = $client->sendMessage($chatId, strip_tags($text), ['parse_mode' => null]);
                }

                if (! $result['ok'] && (int) $result['status'] === 429) {
                    sleep(min(10, max(1, (int) $result['retry_after'])));
                    $result = $client->sendMessage($chatId, $text);
                }

                if (! $result['ok'] && (int) $result['status'] === 403) {
                    $this->unlink($businessId);
                } elseif (! $result['ok']) {
                    Log::warning('Telegram send failed: '.$result['status'].' '.$result['description']);
                }
            } catch (\Throwable $e) {
                Log::warning('Telegram flush failed: '.$e->getMessage());
            }
        }
    }

    protected function unlink(int $businessId): void
    {
        $business = Business::find($businessId);
        if (empty($business)) {
            return;
        }

        $settings = is_array($business->common_settings) ? $business->common_settings : [];
        unset($settings['telegram']['chat_id'], $settings['telegram']['username']);
        $business->common_settings = $settings;
        $business->save();
    }

    protected function safely(string $what, callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::warning("Telegram notification [{$what}] failed: ".get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine());
        }
    }

    // ---------------------------------------------------------------------
    // Data helpers
    // ---------------------------------------------------------------------

    protected function isFinalSale($t): bool
    {
        if (empty($t) || $t->type !== 'sell' || $t->status !== 'final') {
            return false;
        }

        return empty($t->is_suspend);
    }

    protected function paidAmount(int $transactionId): float
    {
        $row = DB::table('transaction_payments')
            ->where('transaction_id', $transactionId)
            ->selectRaw('COALESCE(SUM(IF(is_return = 1, -amount, amount)), 0) as paid')
            ->first();

        return (float) ($row->paid ?? 0);
    }

    protected function contactDue($contactId, int $businessId): ?float
    {
        if (empty($contactId)) {
            return null;
        }

        try {
            return (float) app(Util::class)->getContactDue($contactId, $businessId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function balanceLine($contactId, int $businessId, ?Business $business): ?string
    {
        $due = $this->contactDue($contactId, $businessId);
        if ($due === null) {
            return null;
        }

        if (abs($due) < 0.0005) {
            return 'Solde restant : <b>0</b> (client soldé)';
        }

        if ($due < 0) {
            return 'Crédit client : <b>'.$this->money(abs($due), $business).'</b>';
        }

        return 'Solde restant dû : <b>'.$this->money($due, $business).'</b>';
    }

    protected function isWalkIn($contactId): bool
    {
        return (bool) Contact::where('id', $contactId)->value('is_default');
    }

    protected function saleLines(int $transactionId): array
    {
        return DB::table('transaction_sell_lines as tsl')
            ->join('products as p', 'p.id', '=', 'tsl.product_id')
            ->leftJoin('variations as v', 'v.id', '=', 'tsl.variation_id')
            ->where('tsl.transaction_id', $transactionId)
            ->orderBy('tsl.id')
            ->select(
                'tsl.variation_id',
                'tsl.quantity',
                'tsl.unit_price_inc_tax',
                'p.name as product_name',
                'p.sku as product_sku',
                'v.name as variation_name',
                'v.sub_sku'
            )
            ->get()
            ->all();
    }

    protected function business($businessId): ?Business
    {
        $businessId = (int) $businessId;

        if (! array_key_exists($businessId, $this->businesses)) {
            $this->businesses[$businessId] = Business::with('currency')->find($businessId);
        }

        return $this->businesses[$businessId];
    }

    protected function contactName($contactId): string
    {
        $contact = empty($contactId) ? null : Contact::find($contactId);
        if (empty($contact)) {
            return '—';
        }

        $name = trim((string) $contact->name);
        if ($name === '') {
            $name = trim((string) $contact->supplier_business_name);
        }

        return $name !== '' ? $name : '—';
    }

    protected function userName($userId): string
    {
        $user = empty($userId) ? null : User::find($userId);
        if (empty($user)) {
            return '—';
        }

        $name = trim($user->first_name.' '.$user->last_name);

        return $name !== '' ? $name : (string) $user->username;
    }

    protected function locationName($locationId): string
    {
        $name = empty($locationId) ? null : DB::table('business_locations')->where('id', $locationId)->value('name');

        return $name ?: '—';
    }

    protected function paymentMethodLabel($method, int $businessId): string
    {
        try {
            $types = app(Util::class)->payment_types(null, false, $businessId);
            if (! empty($types[$method])) {
                return (string) $types[$method];
            }
        } catch (\Throwable $e) {
            // fall through
        }

        return (string) $method;
    }

    protected function invoiceNo($t): string
    {
        return ! empty($t->invoice_no) ? (string) $t->invoice_no : '#'.$t->id;
    }

    // ---------------------------------------------------------------------
    // Formatting helpers
    // ---------------------------------------------------------------------

    protected function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    protected function money($amount, ?Business $business): string
    {
        $precision = ($business && $business->currency_precision !== null) ? (int) $business->currency_precision : 3;
        $currency = optional($business)->currency;
        $symbol = (optional($currency)->code === 'TND') ? 'DT' : (optional($currency)->symbol ?: 'DT');

        return number_format((float) $amount, $precision, ',', ' ').' '.$symbol;
    }

    protected function qty($quantity): string
    {
        $formatted = rtrim(rtrim(number_format((float) $quantity, 4, ',', ' '), '0'), ',');

        return $formatted === '' ? '0' : $formatted;
    }

    protected function now(?Business $business): string
    {
        $timezone = ($business && ! empty($business->time_zone)) ? $business->time_zone : 'Africa/Tunis';

        try {
            return now()->setTimezone($timezone)->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return now()->format('d/m/Y H:i');
        }
    }

    protected function productLabel($row): string
    {
        $name = (string) $row->product_name;
        $variation = trim((string) ($row->variation_name ?? ''));

        return ($variation !== '' && strtoupper($variation) !== 'DUMMY') ? $name.' - '.$variation : $name;
    }

    /**
     * "• Product × 3 — 90,000 DT" lines, capped so the message stays well under Telegram's 4096 characters.
     */
    protected function formatSaleLines(array $rows, ?Business $business, bool $withPrice, int $max = 12): string
    {
        if (empty($rows)) {
            return '—';
        }

        $out = [];
        foreach (array_slice($rows, 0, $max) as $row) {
            $line = '• '.$this->h($this->productLabel($row)).' × '.$this->qty($row->quantity);
            if ($withPrice && isset($row->unit_price_inc_tax)) {
                $line .= ' — '.$this->money($row->quantity * $row->unit_price_inc_tax, $business);
            }
            $out[] = $line;
        }

        if (count($rows) > $max) {
            $out[] = '… et '.(count($rows) - $max).' autres lignes';
        }

        return implode("\n", $out);
    }

    /**
     * "• Product (SKU) : −3" lines.
     */
    protected function formatQtyLines(array $rows, int $max, string $prefix = ''): string
    {
        if (empty($rows)) {
            return '—';
        }

        $out = [];
        foreach (array_slice($rows, 0, $max) as $row) {
            $sku = $row->sub_sku ?: ($row->product_sku ?? '');
            $out[] = '• '.$this->h($this->productLabel($row))
                .($sku !== '' ? ' ('.$this->h($sku).')' : '')
                .' : '.$prefix.$this->qty($row->quantity);
        }

        if (count($rows) > $max) {
            $out[] = '… et '.(count($rows) - $max).' autres lignes';
        }

        return implode("\n", $out);
    }

    protected function clip(string $text): string
    {
        // Telegram's limit is 4096 characters. If a tag is cut, flush() resends the text as plain text.
        return mb_strlen($text) > 3900 ? mb_substr($text, 0, 3890)."\n…" : $text;
    }
}
