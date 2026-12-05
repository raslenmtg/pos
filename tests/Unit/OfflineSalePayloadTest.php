<?php

namespace Tests\Unit;

use App\Utils\OfflineSalePayload;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit test (no framework boot, no database): OfflineSalePayload only does validation and arithmetic.
 * The totals vectors are shared with the browser calculator test (tests/offline-pos/calc.test.js).
 */
class OfflineSalePayloadTest extends TestCase
{
    private const NOW = 1796385600; // 2026-12-04 12:00:00 UTC

    private function sale(array $override = []): array
    {
        return array_replace([
            'uuid' => '0b9d6a4e-8f7c-4c1a-9d52-3e1f5a7b9c01',
            'local_ref' => 'HL-0001',
            'created_at' => '2026-12-04T11:30:00.000Z',
            'location_id' => 1,
            'contact_id' => 7,
            'tax_rate_id' => null,
            'lines' => [[
                'product_id' => 10, 'variation_id' => 11, 'quantity' => 2,
                'unit_price' => 30, 'unit_price_inc_tax' => 30,
            ]],
            'discount' => null,
            'payments' => [['method' => 'cash', 'amount' => 60]],
            'change_return' => 0,
            'final_total' => 60,
            'note' => '',
        ], $override);
    }

    private function errorsOf(array $override): array
    {
        return OfflineSalePayload::normalize($this->sale($override), self::NOW)['errors'];
    }

    public function test_a_valid_sale_is_accepted_and_normalised()
    {
        $r = OfflineSalePayload::normalize($this->sale(['uuid' => '0B9D6A4E-8F7C-4C1A-9D52-3E1F5A7B9C01', 'contact_id' => '7']), self::NOW);
        $this->assertTrue($r['ok'], implode('; ', $r['errors']));
        $this->assertSame('0b9d6a4e-8f7c-4c1a-9d52-3e1f5a7b9c01', $r['sale']['uuid']);
        $this->assertSame(7, $r['sale']['contact_id']);
        $this->assertSame(2.0, $r['sale']['lines'][0]['quantity']);
        $this->assertSame(strtotime('2026-12-04T11:30:00.000Z'), $r['sale']['created_at']);
    }

    public function test_credit_sale_without_payment_is_valid()
    {
        $r = OfflineSalePayload::normalize($this->sale(['payments' => [], 'change_return' => 0]), self::NOW);
        $this->assertTrue($r['ok']);
        $this->assertSame([], $r['sale']['payments']);
    }

    public function test_identity_is_checked()
    {
        $this->assertNotEmpty($this->errorsOf(['uuid' => 'not-a-uuid']));
        $this->assertNotEmpty($this->errorsOf(['uuid' => null]));
        $this->assertNotEmpty($this->errorsOf(['local_ref' => 'bad ref!']));
        $this->assertNotEmpty($this->errorsOf(['local_ref' => str_repeat('A', 41)]));
    }

    public function test_dates_are_checked()
    {
        $this->assertNotEmpty($this->errorsOf(['created_at' => 'yesterday-ish?']));
        $this->assertNotEmpty($this->errorsOf(['created_at' => '2027-12-04T11:30:00Z']), 'a year ahead');
        $this->assertNotEmpty($this->errorsOf(['created_at' => '2020-01-01T00:00:00Z']), 'years in the past');
        $this->assertSame([], $this->errorsOf(['created_at' => '2026-12-04T12:30:00Z']), 'a till clock half an hour fast is fine');
    }

    public function test_ids_must_be_positive_integers()
    {
        foreach ([0, -1, 1.5, '0', '1e3', 'abc', true, null, [], '007x'] as $bad) {
            $this->assertNotEmpty($this->errorsOf(['contact_id' => $bad]), 'contact_id '.var_export($bad, true));
            $this->assertNotEmpty($this->errorsOf(['location_id' => $bad]), 'location_id '.var_export($bad, true));
        }
    }

    public function test_lines_are_checked()
    {
        $line = $this->sale()['lines'][0];
        $this->assertNotEmpty($this->errorsOf(['lines' => []]));
        $this->assertNotEmpty($this->errorsOf(['lines' => 'x']));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['quantity' => 0])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['quantity' => -3])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['unit_price_inc_tax' => -1])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['unit_price' => null])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['variation_id' => 0])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['quantity' => 2000000])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => array_fill(0, 201, $line)]), 'more than MAX_LINES');
        $this->assertNotEmpty($this->errorsOf(['lines' => ['not an object']]));
        $this->assertSame([], $this->errorsOf(['lines' => [array_replace($line, ['quantity' => 0.125, 'unit_price' => '12.500', 'unit_price_inc_tax' => '12.500'])]]));
    }

    public function test_numbers_must_use_a_dot_never_a_comma()
    {
        $line = $this->sale()['lines'][0];
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['unit_price_inc_tax' => '12,5'])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['unit_price_inc_tax' => '1,250.00'])]]));
        $this->assertNotEmpty($this->errorsOf(['lines' => [array_replace($line, ['quantity' => '1e2'])]]));
        $this->assertNotEmpty($this->errorsOf(['final_total' => 'NaN']));
        $this->assertNotEmpty($this->errorsOf(['final_total' => true]));
        $this->assertNotEmpty($this->errorsOf(['final_total' => null]));
    }

    public function test_amounts_are_capped()
    {
        $this->assertNotEmpty($this->errorsOf(['final_total' => 1.0e12]));
        $this->assertNotEmpty($this->errorsOf(['payments' => [['method' => 'cash', 'amount' => 1.0e12]]]));
    }

    public function test_discount_rules()
    {
        $this->assertSame([], $this->errorsOf(['discount' => ['type' => 'percentage', 'amount' => 100]]));
        $this->assertNotEmpty($this->errorsOf(['discount' => ['type' => 'percentage', 'amount' => 100.5]]));
        $this->assertNotEmpty($this->errorsOf(['discount' => ['type' => 'weird', 'amount' => 5]]));
        $this->assertNotEmpty($this->errorsOf(['discount' => ['type' => 'fixed', 'amount' => -5]]));
        $this->assertNotEmpty($this->errorsOf(['discount' => 'ten']));

        $zero = OfflineSalePayload::normalize($this->sale(['discount' => ['type' => 'fixed', 'amount' => 0]]), self::NOW);
        $this->assertTrue($zero['ok']);
        $this->assertNull($zero['sale']['discount'], 'a zero discount is dropped');
    }

    public function test_payments_rules()
    {
        $this->assertNotEmpty($this->errorsOf(['payments' => [['method' => 'card', 'amount' => 60]]]), 'v1 takes cash only');
        $this->assertNotEmpty($this->errorsOf(['payments' => [['method' => 'cash', 'amount' => 0]]]));
        $this->assertNotEmpty($this->errorsOf(['payments' => [['method' => 'cash', 'amount' => -5]]]));
        $this->assertNotEmpty($this->errorsOf(['payments' => 'cash']));
        $this->assertNotEmpty($this->errorsOf(['payments' => array_fill(0, 11, ['method' => 'cash', 'amount' => 1])]));
    }

    public function test_change_cannot_exceed_money_received()
    {
        $this->assertSame([], $this->errorsOf(['payments' => [['method' => 'cash', 'amount' => 100]], 'change_return' => 40]));
        $this->assertNotEmpty($this->errorsOf(['payments' => [['method' => 'cash', 'amount' => 100]], 'change_return' => 100.5]));
        $this->assertNotEmpty($this->errorsOf(['payments' => [], 'change_return' => 5]));
    }

    public function test_note_is_limited()
    {
        $this->assertSame([], $this->errorsOf(['note' => str_repeat('é', 500)]));
        $this->assertNotEmpty($this->errorsOf(['note' => str_repeat('é', 501)]));
        $this->assertNotEmpty($this->errorsOf(['note' => ['x']]));
    }

    public function test_garbage_is_refused_without_throwing()
    {
        foreach ([null, 'x', 5, [], [[]]] as $raw) {
            $r = OfflineSalePayload::normalize($raw, self::NOW);
            $this->assertFalse($r['ok']);
            $this->assertSame([], $r['sale']);
        }
    }

    public function test_refused_sale_returns_every_error_not_only_the_first()
    {
        $r = OfflineSalePayload::normalize(['uuid' => 'x'], self::NOW);
        $this->assertGreaterThan(3, count($r['errors']));
    }

    public function test_totals_match_shared_vectors()
    {
        $vectors = json_decode(file_get_contents(__DIR__.'/../offline-pos/vectors.json'), true);
        $this->assertNotEmpty($vectors['totals']);
        foreach ($vectors['totals'] as $v) {
            $sale = [
                'lines' => array_map(function ($l) {
                    return ['quantity' => (float) $l['quantity'], 'unit_price_inc_tax' => (float) $l['unit_price_inc_tax']];
                }, $v['lines']),
                'discount' => $v['discount'],
            ];
            $got = OfflineSalePayload::computeTotals($sale, (float) $v['order_tax_percent'], (float) $v['timbre']);
            foreach ($v['expected'] as $key => $expected) {
                $this->assertEqualsWithDelta($expected, $got[$key], 0.00005, $v['name'].' / '.$key);
            }
        }
    }
}
