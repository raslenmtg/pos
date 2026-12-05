'use strict';
// Layout rules the offline POS depends on. Run: node --test tests/offlinepos/layout.test.js
const test = require('node:test');
const assert = require('node:assert');
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..', '..');
const publicDir = path.join(root, 'public');

test('API prefix is not a folder of public/ (php artisan serve mangles such URLs: Laravel saw "api/ping")', () => {
    const web = fs.readFileSync(path.join(root, 'routes', 'web.php'), 'utf8');
    const m = web.match(/Route::prefix\('([^']+)'\)->group\(function \(\) \{\s*Route::get\('ping'/);
    assert.ok(m, 'offline API route group not found in routes/web.php');
    const first = m[1].split('/')[0];
    assert.ok(!fs.existsSync(path.join(publicDir, first)), `public/${first} exists: pick another prefix`);
    const net = fs.readFileSync(path.join(publicDir, 'offlinepos', 'js', 'net.js'), 'utf8');
    assert.ok(net.includes(`'../../${m[1]}/'`), 'net.js must build the API URL with the same prefix');
});

test('the service worker never sends a page to a till that has no data', () => {
    const sw = fs.readFileSync(path.join(publicDir, 'offlineposworker.js'), 'utf8');
    assert.ok(/function isReady\(\)/.test(sw));
    assert.ok(!/\.catch\(toOfflineScreen\)/.test(sw), 'redirect must go through pageOrTill()/isReady()');
});
