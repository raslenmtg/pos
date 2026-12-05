<?php

namespace App\Utils;

/**
 * Validates and normalises ONE sale recorded by the offline POS (public/offline-pos).
 *
 * Framework-free on purpose (no Laravel classes): it can be unit-tested on its own and it is the only
 * place that decides what an offline sale is allowed to contain. Everything coming from the browser is
 * untrusted: ids are checked against the database later by OfflineSaleReplay, here we only check shape,
 * types and ranges.
 *
 * Numbers are plain JSON numbers (dot decimal), NOT the business' display format; the replay therefore
 * calls the sale helpers with $uf_data = false.
 */
class OfflineSalePayload
{
    public const MAX_LINES = 200;

    public const MAX_AMOUNT = 99999999.0;

    public const MAX_QUANTITY = 1000000.0;

    /** Payment methods the offline screen can take (v1: cash only). */
    public const METHODS = ['cash'];

    /** A queued sale older than this is refused: it is more likely a wrong device clock than a real sale. */
    public const MAX_AGE_DAYS = 400;

    /**
     * Tolerance, in currency units, between the till's total and the server's own computation. The till
     * sends the total rounded to the business' display precision (like the online POS screen does), so it
     * can legitimately differ by up to half a unit of the last decimal (0.005 for 2 decimals).
     */
    public const TOTAL_TOLERANCE = 0.0051;

    /**
     * @param  mixed  $raw  decoded JSON of one sale
     * @param  int|null  $now  unix time, injectable for tests
     * @return array{ok: bool, errors: string[], sale: array}
     */
    public static function normalize($raw, $now = null): array
    {
        $errors = [];
        $now = $now ?? time();

        if (! is_array($raw)) {
            return ['ok' => false, 'errors' => ['sale must be an object'], 'sale' => []];
        }

        $sale = [];

        // --- identity -------------------------------------------------------------------------------
        $uuid = $raw['uuid'] ?? null;
        if (! is_string($uuid) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid)) {
            $errors[] = 'uuid is missing or not a UUID';
        } else {
            $sale['uuid'] = strtolower($uuid);
        }

        $local_ref = $raw['local_ref'] ?? '';
        if (! is_string($local_ref) || ! preg_match('/^[A-Za-z0-9._-]{0,40}$/', $local_ref)) {
            $errors[] = 'local_ref is invalid';
        } else {
            $sale['local_ref'] = $local_ref;
        }

        // --- time -----------------------------------------------------------------------------------
        $created = $raw['created_at'] ?? null;
        $ts = is_string($created) && strlen($created) <= 40 ? strtotime($created) : false;
        if ($ts === false) {
            $errors[] = 'created_at is missing or not a date';
        } elseif ($ts > $now + 86400) {
            $errors[] = 'created_at is in the future (check the device clock)';
        } elseif ($ts < $now - self::MAX_AGE_DAYS * 86400) {
            $errors[] = 'created_at is too old (check the device clock)';
        } else {
            $sale['created_at'] = $ts;
        }

        // --- ids ------------------------------------------------------------------------------------
        foreach (['location_id', 'contact_id'] as $key) {
            $id = self::positiveInt($raw[$key] ?? null);
            if ($id === null) {
                $errors[] = "$key is missing or invalid";
            } else {
                $sale[$key] = $id;
            }
        }

        $tax_rate_id = $raw['tax_rate_id'] ?? null;
        if ($tax_rate_id === null || $tax_rate_id === '') {
            $sale['tax_rate_id'] = null;
        } elseif (($id = self::positiveInt($tax_rate_id)) === null) {
            $errors[] = 'tax_rate_id is invalid';
        } else {
            $sale['tax_rate_id'] = $id;
        }

        // --- lines ----------------------------------------------------------------------------------
        $lines = $raw['lines'] ?? null;
        $sale['lines'] = [];
        if (! is_array($lines) || $lines === []) {
            $errors[] = 'a sale needs at least one line';
        } elseif (count($lines) > self::MAX_LINES) {
            $errors[] = 'too many lines';
        } else {
            foreach (array_values($lines) as $i => $line) {
                $n = $i + 1;
                if (! is_array($line)) {
                    $errors[] = "line $n is not an object";

                    continue;
                }
                $variation_id = self::positiveInt($line['variation_id'] ?? null);
                $product_id = self::positiveInt($line['product_id'] ?? null);
                $quantity = self::number($line['quantity'] ?? null, self::MAX_QUANTITY);
                $unit_price = self::number($line['unit_price'] ?? null, self::MAX_AMOUNT);
                $unit_price_inc_tax = self::number($line['unit_price_inc_tax'] ?? null, self::MAX_AMOUNT);

                if ($variation_id === null || $product_id === null) {
                    $errors[] = "line $n: product is invalid";
                } elseif ($quantity === null || $quantity <= 0) {
                    $errors[] = "line $n: quantity must be above zero";
                } elseif ($unit_price === null || $unit_price_inc_tax === null) {
                    $errors[] = "line $n: price is invalid";
                } else {
                    $sale['lines'][] = [
                        'variation_id' => $variation_id,
                        'product_id' => $product_id,
                        'quantity' => $quantity,
                        'unit_price' => $unit_price,
                        'unit_price_inc_tax' => $unit_price_inc_tax,
                    ];
                }
            }
        }

        // --- sale-level discount --------------------------------------------------------------------
        $sale['discount'] = null;
        $discount = $raw['discount'] ?? null;
        if ($discount !== null) {
            $type = is_array($discount) ? ($discount['type'] ?? null) : null;
            $amount = is_array($discount) ? self::number($discount['amount'] ?? null, self::MAX_AMOUNT) : null;
            if (! in_array($type, ['fixed', 'percentage'], true) || $amount === null) {
                $errors[] = 'discount is invalid';
            } elseif ($type === 'percentage' && $amount > 100) {
                $errors[] = 'discount above 100%';
            } elseif ($amount > 0) {
                $sale['discount'] = ['type' => $type, 'amount' => $amount];
            }
        }

        // --- payments -------------------------------------------------------------------------------
        $sale['payments'] = [];
        $payments = $raw['payments'] ?? [];
        if (! is_array($payments) || count($payments) > 10) {
            $errors[] = 'payments are invalid';
        } else {
            foreach (array_values($payments) as $i => $payment) {
                $method = is_array($payment) ? ($payment['method'] ?? null) : null;
                $amount = is_array($payment) ? self::number($payment['amount'] ?? null, self::MAX_AMOUNT) : null;
                if (! in_array($method, self::METHODS, true) || $amount === null || $amount <= 0) {
                    $errors[] = 'payment '.($i + 1).' is invalid';
                } else {
                    $sale['payments'][] = ['method' => $method, 'amount' => $amount];
                }
            }
        }

        $change = self::number($raw['change_return'] ?? 0, self::MAX_AMOUNT);
        if ($change === null) {
            $errors[] = 'change_return is invalid';
        }
        $sale['change_return'] = $change ?? 0.0;

        $final_total = self::number($raw['final_total'] ?? null, self::MAX_AMOUNT);
        if ($final_total === null) {
            $errors[] = 'final_total is missing or invalid';
        }
        $sale['final_total'] = $final_total ?? 0.0;

        // cash taken minus change given back must make sense
        $paid = 0.0;
        foreach ($sale['payments'] as $payment) {
            $paid += $payment['amount'];
        }
        if ($sale['change_return'] > $paid + 0.00001) {
            $errors[] = 'change is larger than the money received';
        }

        // --- note -----------------------------------------------------------------------------------
        $note = $raw['note'] ?? '';
        if (! is_string($note) || mb_strlen($note) > 500) {
            $errors[] = 'note is invalid';
        } else {
            $sale['note'] = trim($note);
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'sale' => $errors === [] ? $sale : []];
    }

    /**
     * The same arithmetic ProductUtil::calculateInvoiceTotal() does, without the framework:
     * total_before_tax = sum(qty * unit_price_inc_tax); sale discount fixed or % of total_before_tax;
     * order tax on (total_before_tax - discount); timbre added to the tax; final = before + tax - discount.
     *
     * @return array{total_before_tax: float, discount: float, tax: float, final_total: float}
     */
    public static function computeTotals(array $sale, float $order_tax_percent = 0.0, float $timbre = 0.0): array
    {
        $before = 0.0;
        foreach ($sale['lines'] as $line) {
            $before += $line['quantity'] * $line['unit_price_inc_tax'];
        }

        $discount = 0.0;
        if (! empty($sale['discount'])) {
            $discount = $sale['discount']['type'] === 'fixed'
                ? $sale['discount']['amount']
                : ($sale['discount']['amount'] / 100) * $before;
        }

        $tax = ($order_tax_percent / 100) * ($before - $discount) + $timbre;
        $final = $before + $tax - $discount;

        return [
            'total_before_tax' => round($before, 4),
            'discount' => round($discount, 4),
            'tax' => round($tax, 4),
            'final_total' => round($final, 4),
        ];
    }

    /** Strictly positive integer from an int or a digit-only string; rejects bools, floats, "1e3", "0". */
    private static function positiveInt($value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (is_string($value) && preg_match('/^[1-9][0-9]{0,17}$/', $value)) {
            return (int) $value;
        }

        return null;
    }

    /**
     * Finite, non-negative number from an int/float or a dot-decimal string (never a comma: that would be
     * a display-formatted number and is ambiguous). Rounded to the 4 decimals the database keeps.
     */
    private static function number($value, float $max): ?float
    {
        if (is_bool($value) || $value === null) {
            return null;
        }
        if (is_string($value) && ! preg_match('/^[0-9]+(\.[0-9]+)?$/', $value)) {
            return null;
        }
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return null;
        }
        $number = (float) $value;
        if (! is_finite($number) || $number < 0 || $number > $max) {
            return null;
        }

        return round($number, 4);
    }
}
