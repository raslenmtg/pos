'use strict';
// Run: node --test tests/offline-pos/
const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const c = require('../../public/offline-pos/js/calc.js');
const vectors = require('./vectors.json');

const near = (a, b, msg) => assert.ok(Math.abs(a - b) < 0.00005, `${msg || ''} expected ${b} got ${a}`);

test('totals match the vectors shared with the PHP test', () => {
    assert.ok(vectors.totals.length >= 5);
    for (const v of vectors.totals) {
        const got = c.totals({ lines: v.lines, discount: v.discount }, v.order_tax_percent, v.timbre);
        for (const k of Object.keys(v.expected)) near(got[k], v.expected[k], `${v.name} / ${k}`);
    }
});

test('round: half away from zero, immune to binary noise', () => {
    assert.equal(c.round(1.0005, 3), 1.001);      // 1.0005 is 1.000499999... in binary
    assert.equal(c.round(2.675, 2), 2.68);
    assert.equal(c.round(-2.675, 2), -2.68);
    assert.equal(c.round(0.1 + 0.2, 4), 0.3);
    assert.equal(c.round(143.7325, 3), 143.733);
});

test('parseNum reads French and English input, refuses junk', () => {
    assert.equal(c.parseNum('12,5'), 12.5);
    assert.equal(c.parseNum('12.5'), 12.5);
    assert.equal(c.parseNum(' 1 250,500 '), 1250.5);
    assert.equal(c.parseNum('1.250,50'), 1250.5);
    assert.equal(c.parseNum('1,250.50'), 1250.5);
    assert.equal(c.parseNum(7), 7);
    for (const bad of ['', 'abc', '1e3', '--2', null, undefined, NaN, Infinity, '1,2,3x']) assert.ok(Number.isNaN(c.parseNum(bad)), String(bad));
});

test('fmt: 3 decimals, comma, narrow space thousands', () => {
    assert.equal(c.fmt(1234.5, 3), '1 234,500');
    assert.equal(c.fmt(0, 3), '0,000');
    assert.equal(c.fmt(-0.0001, 3), '0,000');
    assert.equal(c.fmt(-12.5, 3), '-12,500');
    assert.equal(c.fmt(1234567.891, 2), '1 234 567,89');
});

test('discount cleaning', () => {
    assert.deepEqual(c.cleanDiscount('percentage', '10', 100), { discount: { type: 'percentage', amount: 10 }, error: null });
    assert.deepEqual(c.cleanDiscount('fixed', '5,5', 100), { discount: { type: 'fixed', amount: 5.5 }, error: null });
    assert.equal(c.cleanDiscount('percentage', '101', 100).discount, null);
    assert.ok(c.cleanDiscount('percentage', '101', 100).error);
    assert.ok(c.cleanDiscount('fixed', '150', 100).error);
    assert.deepEqual(c.cleanDiscount('fixed', '', 100), { discount: null, error: null });
    assert.deepEqual(c.cleanDiscount('fixed', '0', 100), { discount: null, error: null });
});

const prod = { v: 11, p: 10, n: 'Huile 1L', s: 'H001', dsp: 10, spit: 10, es: 1, q: 5, u: 'pcs', dec: 0 };

test('cart: same variation merges, group percentage prices the line', () => {
    const cart = { lines: [], discount: null };
    c.addToCart(cart, prod, 0, 1);
    c.addToCart(cart, prod, 0, 2);
    assert.equal(cart.lines.length, 1);
    assert.equal(cart.lines[0].quantity, 3);

    const cart2 = { lines: [], discount: null };
    c.addToCart(cart2, prod, 10, 1);   // customer group +10 %
    assert.equal(cart2.lines[0].unit_price_inc_tax, 11);
    assert.equal(cart2.lines[0].unit_price, 11);
});

test('cart: changing customer re-prices existing lines', () => {
    const cart = { lines: [], discount: null };
    c.addToCart(cart, prod, 0, 2);
    c.repriceCart(cart, { 11: prod }, -5);
    assert.equal(cart.lines[0].unit_price_inc_tax, 9.5);
    assert.equal(cart.lines[0].quantity, 2);
});

test('quantity input', () => {
    assert.equal(c.cleanQuantity('2', false), 2);
    assert.equal(c.cleanQuantity('2,6', false), 3);
    assert.equal(c.cleanQuantity('0,25', true), 0.25);
    assert.equal(c.cleanQuantity('0,0001', true), NaN);
    assert.ok(Number.isNaN(c.cleanQuantity('-1', true)));
    assert.ok(Number.isNaN(c.cleanQuantity('abc', true)));
    assert.ok(Number.isNaN(c.cleanQuantity('0,4', false)));
});

test('settle: exact, change, partial, credit', () => {
    assert.deepEqual(c.settle(181, 200), { payments: [{ method: 'cash', amount: 200 }], change_return: 19, due: 0 });
    assert.deepEqual(c.settle(181, 181), { payments: [{ method: 'cash', amount: 181 }], change_return: 0, due: 0 });
    assert.deepEqual(c.settle(181, 100), { payments: [{ method: 'cash', amount: 100 }], change_return: 0, due: 81 });
    assert.deepEqual(c.settle(181, 0), { payments: [], change_return: 0, due: 181 });
    assert.deepEqual(c.settle(181, NaN), { payments: [], change_return: 0, due: 181 });
});

test('balances: server due + queued sales, same as the ledger rule', () => {
    const cashSale = { final_total: 60, payments: [{ method: 'cash', amount: 100 }], change_return: 40 };
    const creditSale = { final_total: 200, payments: [], change_return: 0 };
    const partial = { final_total: 100, payments: [{ method: 'cash', amount: 30 }], change_return: 0 };
    assert.equal(c.saleDue(cashSale), 0);
    assert.equal(c.saleDue(creditSale), 200);
    assert.equal(c.saleDue(partial), 70);
    assert.equal(c.projectedBalance(1000, [cashSale, creditSale, partial]), 1270);
    assert.equal(c.projectedBalance(null, []), 0);
    assert.equal(c.projectedBalance(-50, [creditSale]), 150);
});

test('credit limit warning', () => {
    assert.equal(c.creditExceeded(null, 0, 500), false);
    assert.equal(c.creditExceeded(1000, 800, 100), false);
    assert.equal(c.creditExceeded(1000, 800, 300), true);
    assert.equal(c.creditExceeded(1000, 800, 200), false, 'exactly at the limit is allowed');
    assert.equal(c.creditExceeded(1000, 2000, 0), false, 'a paid sale never triggers it');
});

test('uuid4 has the right shape and does not repeat', () => {
    const rb = (n) => crypto.randomBytes(n);
    const seen = new Set();
    for (let i = 0; i < 2000; i++) {
        const u = c.uuid4(rb);
        assert.match(u, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
        seen.add(u);
    }
    assert.equal(seen.size, 2000);
    // fixed bytes: stable output
    assert.equal(c.uuid4(() => new Uint8Array(16)), '00000000-0000-4000-8000-000000000000');
});

test('local reference matches what the server accepts', () => {
    const r = c.localRef('K3F', 7);
    assert.equal(r, 'HL-K3F-0007');
    assert.match(r, /^[A-Za-z0-9._-]{0,40}$/);
    assert.equal(c.localRef('K3F', 12345), 'HL-K3F-12345');
});

test('retry schedule grows then caps', () => {
    assert.deepEqual([1, 2, 3, 4, 5, 6, 99].map(c.backoffSeconds), [5, 15, 60, 300, 900, 900, 900]);
    assert.equal(c.backoffSeconds(0), 5);
});

test('product search: exact sku first, then prefix, then words', () => {
    const list = [
        { v: 1, n: 'Huile olive 1L', s: 'H001' },
        { v: 2, n: 'Huile tournesol 1L', s: 'H0011' },
        { v: 3, n: 'Savon H001 spécial', s: 'S9' },
        { v: 4, n: 'Sucre 1kg', s: 'SU1' },
    ].map(c.indexProduct);
    assert.deepEqual(c.searchProducts(list, 'h001').map(p => p.v), [1, 2, 3]);
    assert.deepEqual(c.searchProducts(list, 'huile 1l').map(p => p.v), [1, 2]);
    assert.deepEqual(c.searchProducts(list, 'HUILE OLIVE').map(p => p.v), [1]);
    assert.deepEqual(c.searchProducts(list, '  '), []);
    assert.deepEqual(c.searchProducts(list, 'zzz'), []);
    assert.equal(c.searchProducts(list, 'h', 2).length, 2);
});
