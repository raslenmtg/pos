/*
 * Offline POS - pure logic (no DOM, no IndexedDB, no network): totals, cart rules, balances, numbers.
 * Loaded as a plain script in the browser (window.OPOS.calc) and with require() in the Node tests.
 *
 * The totals MUST stay identical to App\Utils\OfflineSalePayload::computeTotals() and therefore to
 * ProductUtil::calculateInvoiceTotal(): prices are TTC, the sale discount is taken on the TTC sum, the
 * order tax applies to (sum - discount) and the timbre fiscal is added to the tax.
 * tests/offline-pos/calc.test.js runs both against tests/offline-pos/vectors.json.
 */
(function (root) {
    'use strict';

    /** Round half away from zero at `places` decimals, immune to binary noise such as 1.0049999999. */
    function round(x, places) {
        var f = Math.pow(10, places);
        var s = x < 0 ? -1 : 1;
        return s * Math.round(Math.abs(x) * f + 1e-9) / f;
    }

    /** "12,5" / "12.5" / " 1 250,500 " -> 12.5 / 1250.5; anything unreadable -> NaN. */
    function parseNum(v) {
        if (typeof v === 'number') return isFinite(v) ? v : NaN;
        if (v === null || v === undefined) return NaN;
        var s = String(v).replace(/[\s  ]/g, '');
        if (s === '') return NaN;
        // both separators present: the last one is the decimal mark
        var lastComma = s.lastIndexOf(','), lastDot = s.lastIndexOf('.');
        if (lastComma > -1 && lastDot > -1) {
            s = lastComma > lastDot ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
        } else if (lastComma > -1) {
            s = s.replace(',', '.');
        }
        return /^-?\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN;
    }

    /** 1234.5, 3 -> "1 234,500" (narrow no-break space, comma decimal: how the shop reads amounts). */
    function fmt(n, places) {
        if (!isFinite(n)) return '';
        places = places === undefined ? 3 : places;
        var neg = n < 0 && round(n, places) !== 0;
        var parts = round(Math.abs(n), places).toFixed(places).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (neg ? '-' : '') + parts.join(',');
    }

    function lineTotal(line) {
        return line.quantity * line.unit_price_inc_tax;
    }

    /**
     * @param {{lines: Array<{quantity:number, unit_price_inc_tax:number}>, discount: ?{type:string, amount:number}}} cart
     * @param {number} orderTaxPercent
     * @param {number} timbre
     */
    function totals(cart, orderTaxPercent, timbre) {
        var before = 0;
        (cart.lines || []).forEach(function (l) { before += lineTotal(l); });

        var discount = 0;
        if (cart.discount && cart.discount.amount > 0) {
            discount = cart.discount.type === 'fixed'
                ? cart.discount.amount
                : (cart.discount.amount / 100) * before;
        }
        var tax = ((orderTaxPercent || 0) / 100) * (before - discount) + (timbre || 0);
        var final = before + tax - discount;
        return {
            total_before_tax: round(before, 4),
            discount: round(discount, 4),
            tax: round(tax, 4),
            final_total: round(final, 4)
        };
    }

    /**
     * Sale-level discount sanity: a fixed discount cannot exceed the sum, a percentage cannot exceed 100.
     * Returns the cleaned discount (or null) and a message when something was refused.
     */
    function cleanDiscount(type, rawAmount, before) {
        var amount = parseNum(rawAmount);
        if (!(amount > 0)) return { discount: null, error: null };
        if (type === 'percentage' && amount > 100) return { discount: null, error: 'Remise supérieure à 100 %' };
        if (type === 'fixed' && amount > before + 1e-9) return { discount: null, error: 'Remise supérieure au total' };
        return { discount: { type: type === 'percentage' ? 'percentage' : 'fixed', amount: amount }, error: null };
    }

    // ---- cart ------------------------------------------------------------------------------------
    /** Price the customer pays for one unit, after the customer group's percentage (like getSellLineRow). */
    function unitPrices(product, cgPct) {
        var k = 1 + (cgPct || 0) / 100;
        return {
            unit_price: round(product.dsp * k, 4),
            unit_price_inc_tax: round(product.spit * k, 4)
        };
    }

    /** Adds one unit (or `qty`) of a product; the same variation merges into its existing line. */
    function addToCart(cart, product, cgPct, qty) {
        qty = qty > 0 ? qty : 1;
        var existing = null;
        cart.lines.forEach(function (l) { if (l.variation_id === product.v) existing = l; });
        if (existing) {
            existing.quantity = round(existing.quantity + qty, 4);
            return existing;
        }
        var p = unitPrices(product, cgPct);
        var line = {
            product_id: product.p,
            variation_id: product.v,
            name: product.n,
            sku: product.s || '',
            unit: product.u || '',
            allow_decimal: !!product.dec,
            stock_managed: !!product.es,
            quantity: round(qty, 4),
            unit_price: p.unit_price,
            unit_price_inc_tax: p.unit_price_inc_tax
        };
        cart.lines.push(line);
        return line;
    }

    /** Re-prices every line when the customer (hence the group percentage) changes. */
    function repriceCart(cart, productsByVariation, cgPct) {
        cart.lines.forEach(function (l) {
            var product = productsByVariation[l.variation_id];
            if (!product) return;
            var p = unitPrices(product, cgPct);
            l.unit_price = p.unit_price;
            l.unit_price_inc_tax = p.unit_price_inc_tax;
        });
    }

    /** Quantity typed by the cashier: > 0, whole when the unit does not allow decimals, 3 decimals max. */
    function cleanQuantity(raw, allowDecimal) {
        var q = parseNum(raw);
        if (!(q > 0)) return NaN;
        q = allowDecimal ? round(q, 3) : Math.round(q);
        return q > 0 ? q : NaN;
    }

    // ---- balances ---------------------------------------------------------------------------------
    /** Money the customer still owes for ONE queued sale (what the sale adds to his balance). */
    function saleDue(sale) {
        var paid = 0;
        (sale.payments || []).forEach(function (p) { paid += p.amount; });
        return round(sale.final_total - (paid - (sale.change_return || 0)), 4);
    }

    /** Server balance at the last snapshot + every sale still waiting in the queue = "solde estimé". */
    function projectedBalance(serverDue, pendingSales) {
        var due = serverDue || 0;
        (pendingSales || []).forEach(function (s) { due += saleDue(s); });
        return round(due, 4);
    }

    /** Warns (does not block) when the sale would push the customer over his credit limit. */
    function creditExceeded(creditLimit, projectedBefore, thisSaleDue) {
        if (creditLimit === null || creditLimit === undefined || !(creditLimit > 0)) return false;
        if (!(thisSaleDue > 0)) return false;
        return projectedBefore + thisSaleDue > creditLimit + 1e-9;
    }

    // ---- payments ---------------------------------------------------------------------------------
    /**
     * @param {number} total   amount due (final_total)
     * @param {number} tendered cash handed over; 0 / NaN = credit sale
     * @returns {{payments: Array, change_return: number, due: number}}
     */
    function settle(total, tendered) {
        total = round(total, 4);
        if (!(tendered > 0)) return { payments: [], change_return: 0, due: total };
        tendered = round(tendered, 4);
        var change = tendered > total ? round(tendered - total, 4) : 0;
        return {
            payments: [{ method: 'cash', amount: tendered }],
            change_return: change,
            due: tendered >= total ? 0 : round(total - tendered, 4)
        };
    }

    // ---- identity ---------------------------------------------------------------------------------
    function uuid4(randomBytes) {
        var b = randomBytes(16);
        b[6] = (b[6] & 0x0f) | 0x40;
        b[8] = (b[8] & 0x3f) | 0x80;
        var h = [];
        for (var i = 0; i < 16; i++) h.push((b[i] + 0x100).toString(16).slice(1));
        return h.slice(0, 4).join('') + '-' + h.slice(4, 6).join('') + '-' + h.slice(6, 8).join('') + '-' + h.slice(8, 10).join('') + '-' + h.slice(10).join('');
    }

    /** HL-<till code>-<sequence>: unique per device, readable on a paper ticket. */
    function localRef(tillCode, seq) {
        return 'HL-' + tillCode + '-' + String(seq).padStart(4, '0');
    }

    // ---- retry schedule ----------------------------------------------------------------------------
    var BACKOFF_SECONDS = [5, 15, 60, 300, 900];
    function backoffSeconds(attempts) {
        return BACKOFF_SECONDS[Math.min(Math.max(attempts, 1), BACKOFF_SECONDS.length) - 1];
    }

    /** Looks for the best match of a typed/scanned code: exact SKU first, then name words. */
    function searchProducts(products, term, limit) {
        limit = limit || 30;
        var t = String(term || '').trim().toLowerCase();
        if (!t) return [];
        var exact = [], starts = [], words = [];
        var parts = t.split(/\s+/);
        for (var i = 0; i < products.length && exact.length + starts.length + words.length < 400; i++) {
            var p = products[i];
            var sku = p._s;
            if (sku === t) { exact.push(p); continue; }
            if (sku && sku.indexOf(t) === 0) { starts.push(p); continue; }
            var name = p._n, ok = true;
            for (var j = 0; j < parts.length; j++) { if (name.indexOf(parts[j]) === -1 && !(sku && sku.indexOf(parts[j]) !== -1)) { ok = false; break; } }
            if (ok) words.push(p);
        }
        return exact.concat(starts, words).slice(0, limit);
    }

    /** Adds the lower-case search keys the in-memory index needs. */
    function indexProduct(p) {
        p._n = String(p.n || '').toLowerCase();
        p._s = String(p.s || '').toLowerCase();
        return p;
    }

    var api = {
        round: round, parseNum: parseNum, fmt: fmt, lineTotal: lineTotal, totals: totals,
        cleanDiscount: cleanDiscount, unitPrices: unitPrices, addToCart: addToCart, repriceCart: repriceCart,
        cleanQuantity: cleanQuantity, saleDue: saleDue, projectedBalance: projectedBalance,
        creditExceeded: creditExceeded, settle: settle, uuid4: uuid4, localRef: localRef,
        backoffSeconds: backoffSeconds, searchProducts: searchProducts, indexProduct: indexProduct
    };

    root.OPOS = root.OPOS || {};
    root.OPOS.calc = api;
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof self !== 'undefined' ? self : this);
