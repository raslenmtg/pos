# Offline POS: browser tests

Real Chromium (Playwright) against a small mock of the three `offlineposapi/*` endpoints
(`mock_server.js`). They check the till and the sync engine, not the Laravel code.

    pip install playwright && playwright install chromium
    python3 tests/offlinepos/e2e/suite.py          # prints ok/FAIL per check
    php tests/offlinepos/e2e/contract.php /tmp/opos_sales_t02.json /tmp/opos_sales_t11.json

The second command feeds the sales the browser produced to the real PHP validator
(`App\Utils\OfflineSalePayload`) and compares the totals.

Also run `node --test tests/offlinepos/calc.test.js tests/offlinepos/layout.test.js` (calculation vectors and
layout rules, e.g. the API prefix must not be a folder of `public/`).

Not covered here: `OfflineSaleReplay`, `OfflineSyncController` and the migration. They need a test
on a real database (see the commit message).
