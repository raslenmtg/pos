/*
 * Offline POS - provisional 80 mm ticket, built locally (no server, no template engine).
 * It is NOT the invoice: the real invoice number only exists once the sale reaches the server, so the
 * ticket carries the till's own reference (HL-XXX-0001) and says so.
 *
 * Pure function: buildTicketHtml(view, meta) -> full HTML document string. Every dynamic value goes
 * through esc(): product and customer names come from the database and are never trusted as markup.
 */
(function (root) {
    'use strict';

    var calc = (root.OPOS && root.OPOS.calc) || (typeof require !== 'undefined' ? require('./calc.js') : null);

    function esc(v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function two(n) { return String(n).padStart(2, '0'); }

    function dateText(iso) {
        var d = new Date(iso);
        if (isNaN(d.getTime())) return '';
        return two(d.getDate()) + '/' + two(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + two(d.getHours()) + ':' + two(d.getMinutes());
    }

    /**
     * view = { ref, created_at, cashier, customer: {name}, lines: [{name, quantity, unit, unit_price_inc_tax}],
     *          totals: {total_before_tax, discount, tax, final_total}, tendered, change_return, due,
     *          precision, server?: {invoice_no} }
     * meta = snapshot meta (business, locations)
     */
    function buildTicketHtml(view, meta) {
        var p = view.precision === undefined ? 3 : view.precision;
        var money = function (n) { return calc.fmt(n, p); };
        var business = (meta && meta.business) || {};
        var location = ((meta && meta.locations) || []).filter(function (l) { return l.id === view.location_id; })[0] || {};
        var totals = view.totals || {};

        var rows = (view.lines || []).map(function (l) {
            var qty = calc.fmt(l.quantity, l.quantity % 1 === 0 ? 0 : 3);
            return '<tr class="item"><td colspan="3">' + esc(l.name) + '</td></tr>' +
                '<tr><td>' + esc(qty) + (l.unit ? ' ' + esc(l.unit) : '') + ' x ' + esc(money(l.unit_price_inc_tax)) +
                '</td><td></td><td class="r">' + esc(money(l.quantity * l.unit_price_inc_tax)) + '</td></tr>';
        }).join('');

        var sumRows = '';
        sumRows += '<tr><td>Sous-total TTC</td><td class="r">' + esc(money(totals.total_before_tax)) + '</td></tr>';
        if (totals.discount > 0) sumRows += '<tr><td>Remise</td><td class="r">-' + esc(money(totals.discount)) + '</td></tr>';
        if (totals.tax > 0) sumRows += '<tr><td>' + (business.timbre && business.timbre.enabled ? 'Timbre fiscal / taxe' : 'Taxe') + '</td><td class="r">' + esc(money(totals.tax)) + '</td></tr>';
        sumRows += '<tr class="total"><td>TOTAL TTC</td><td class="r">' + esc(money(totals.final_total)) + '</td></tr>';
        if (view.tendered > 0) {
            sumRows += '<tr><td>Espèces reçues</td><td class="r">' + esc(money(view.tendered)) + '</td></tr>';
            if (view.change_return > 0) sumRows += '<tr><td>Rendu</td><td class="r">' + esc(money(view.change_return)) + '</td></tr>';
        }
        if (view.due > 0) sumRows += '<tr class="due"><td>Reste à payer (crédit)</td><td class="r">' + esc(money(view.due)) + '</td></tr>';

        var address = [location.landmark, location.city].filter(Boolean).join(', ');

        return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>' + esc(view.ref) + '</title><style>' +
            '@page{size:80mm auto;margin:0}' +
            '*{box-sizing:border-box}' +
            'body{margin:0;width:72mm;padding:4mm 3mm;font:12px/1.35 "Courier New",Consolas,monospace;color:#000}' +
            'h1{font-size:15px;margin:0 0 2px;text-align:center}' +
            '.c{text-align:center}.r{text-align:right;white-space:nowrap}.small{font-size:10.5px}' +
            '.badge{border:1px solid #000;margin:6px 0;padding:2px;text-align:center;font-weight:bold;letter-spacing:.5px}' +
            'table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:1px 0}' +
            'tr.item td{padding-top:4px;font-weight:bold}' +
            'hr{border:0;border-top:1px dashed #000;margin:6px 0}' +
            'tr.total td{font-size:14px;font-weight:bold;border-top:1px solid #000;padding-top:3px}' +
            'tr.due td{font-weight:bold}' +
            '</style></head><body>' +
            '<h1>' + esc(business.name || '') + '</h1>' +
            (location.name ? '<div class="c small">' + esc(location.name) + '</div>' : '') +
            (address ? '<div class="c small">' + esc(address) + '</div>' : '') +
            (location.mobile ? '<div class="c small">Tél : ' + esc(location.mobile) + '</div>' : '') +
            (business.tax_number_1 ? '<div class="c small">' + esc(business.tax_label_1 || 'MF') + ' : ' + esc(business.tax_number_1) + '</div>' : '') +
            '<div class="badge">TICKET PROVISOIRE<br>VENTE HORS LIGNE</div>' +
            '<table class="small"><tr><td>Réf. caisse</td><td class="r">' + esc(view.ref) + '</td></tr>' +
            (view.server && view.server.invoice_no ? '<tr><td>Facture n°</td><td class="r">' + esc(view.server.invoice_no) + '</td></tr>' : '') +
            '<tr><td>Date</td><td class="r">' + esc(dateText(view.created_at)) + '</td></tr>' +
            (view.cashier ? '<tr><td>Caissier</td><td class="r">' + esc(view.cashier) + '</td></tr>' : '') +
            '<tr><td>Client</td><td class="r">' + esc((view.customer && view.customer.name) || '') + '</td></tr></table>' +
            '<hr><table>' + rows + '</table><hr>' +
            '<table>' + sumRows + '</table><hr>' +
            '<div class="c small">Merci de votre visite.<br>Ticket établi hors connexion : la facture définitive est enregistrée à la reconnexion.</div>' +
            '</body></html>';
    }

    var api = { buildTicketHtml: buildTicketHtml, esc: esc, dateText: dateText };
    root.OPOS = root.OPOS || {};
    root.OPOS.receipt = api;
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof self !== 'undefined' ? self : this);
