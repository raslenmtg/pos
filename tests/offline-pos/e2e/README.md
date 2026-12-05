# Offline POS: browser tests

Real Chromium (Playwright) against a small mock of the three `offline-pos-api/*` endpoints
(`mock_server.js`). They check the till and the sync engine, not the Laravel code.

    pip install playwright && playwright install chromium
    python3 tests/offline-pos/e2e/suite.py          # prints ok/FAIL per check
    php tests/offline-pos/e2e/contract.php /tmp/opos_sales_t02.json /tmp/opos_sales_t11.json

The second command feeds the sales the browser produced to the real PHP validator
(`App\Utils\OfflineSalePayload`) and compares the totals.

Also run `node --test tests/offline-pos/calc.test.js tests/offline-pos/layout.test.js` (calculation vectors and
layout rules, e.g. the API prefix must not be a folder of `public/`).

Not covered here: `OfflineSaleReplay`, `OfflineSyncController` and the migration. They need a test
on a real database (see the commit message).
