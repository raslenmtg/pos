<?php
// Feeds sales captured from the browser suite to the real PHP validator and totals calculator.
// Usage: php tests/offline-pos/e2e/contract.php /tmp/opos_sales_t02.json /tmp/opos_sales_t11.json
require __DIR__ . '/../../../app/Utils/OfflineSalePayload.php';
use App\Utils\OfflineSalePayload;
$n = 0; $bad = 0;
foreach (array_slice($argv, 1) as $file) {
    foreach (json_decode(file_get_contents($file), true) as $sale) {
        $n++;
        $r = OfflineSalePayload::normalize($sale);
        if (!$r['ok']) { $bad++; echo "REJECTED by PHP validator: ".implode('; ', $r['errors'])."\n".json_encode($sale)."\n"; continue; }
        // mock business: timbre 1.000 enabled, no order tax
        $t = OfflineSalePayload::computeTotals($r['sale'], 0.0, 1.0);
        if (abs($t['final_total'] - $r['sale']['final_total']) > OfflineSalePayload::TOTAL_TOLERANCE) { $bad++; echo "TOTAL MISMATCH browser {$r['sale']['final_total']} vs PHP {$t['final_total']}\n"; continue; }
        $paid = array_sum(array_column($r['sale']['payments'], 'amount'));
        echo "ok  {$r['sale']['local_ref']}  total {$t['final_total']}  paid $paid  change {$r['sale']['change_return']}\n";
    }
}
echo "$n browser sales checked against the PHP validator, $bad problem(s)\n";
exit($bad ? 1 : 0);
