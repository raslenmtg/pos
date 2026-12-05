'use strict';
// Stand-in for the Laravel side: serves /pos/create (stub), the real public/ folder, and the three
// /offline-pos-api endpoints with the same shapes as OfflineSyncController. Behaviour is steered by /__ctl.
const http = require('http');
const fs = require('fs');
const path = require('path');
const PUBLIC = process.argv[2];
const PORT = parseInt(process.argv[3], 10);
const MIME = { '.html': 'text/html; charset=utf-8', '.js': 'application/javascript', '.css': 'text/css', '.json': 'application/json', '.txt': 'text/plain' };

function fresh() {
    return {
        token: 'tok-' + Math.random().toString(36).slice(2),
        mode: { posDelayMs: 0, ping: 'ok', fail500: 0, csrfOnce: false, auth: false, delayMs: 0, rejectUuids: [], dropAfterProcess: 0, gatewayAfterProcess: 0, snapshotDelayMs: 0, productsVersion: 1 },
        sales: new Map(), received: [], batches: 0, seq: 0, balances: {},
        log: []
    };
}
let st = fresh();

const KNOWN = [
    { v: 11, p: 10, n: 'Huile olive 1L', s: 'H001', dsp: 12.5, spit: 12.5, tax: 19, es: 1, q: 50, u: 'pcs', dec: 0 },
    { v: 12, p: 11, n: 'Savon de Marseille', s: 'S001', dsp: 3.2, spit: 3.2, tax: 19, es: 1, q: 2, u: 'pcs', dec: 0 },
    { v: 13, p: 12, n: 'Eau minérale 1.5L', s: 'E001', dsp: 1.1, spit: 1.1, tax: 19, es: 1, q: 300, u: 'pcs', dec: 0 },
    { v: 14, p: 13, n: 'Farine vrac (kg)', s: 'F001', dsp: 1.45, spit: 1.45, tax: 0, es: 1, q: 80, u: 'kg', dec: 1 },
    { v: 15, p: 14, n: 'Livraison', s: 'SRV1', dsp: 5, spit: 5, tax: 0, es: 0, q: null, u: 'pcs', dec: 0 },
    { v: 16, p: 15, n: 'Nom <b>piégé</b> & "cher"', s: 'X<1>', dsp: 2, spit: 2, tax: 0, es: 0, q: null, u: 'pcs', dec: 0 }
];
const PRODUCTS = KNOWN.slice();
for (let i = 1; i <= 2000; i++) PRODUCTS.push({ v: 1000 + i, p: 500 + i, n: 'Produit ' + i, s: 'P' + String(i).padStart(5, '0'), dsp: 1 + (i % 50), spit: 1 + (i % 50), tax: 19, es: 1, q: 10, u: 'pcs', dec: 0 });
const CONTACTS = [
    { id: 1, name: 'Client comptoir', mobile: null, credit_limit: null, default: true, cg_pct: 0, offline_ok: true, due: 0 },
    { id: 7, name: 'Société Alpha', mobile: '20111222', credit_limit: 5000, default: false, cg_pct: 0, offline_ok: true, due: 1000 },
    { id: 8, name: 'Client Export', mobile: null, credit_limit: null, default: false, cg_pct: 0, offline_ok: false, due: 0 },
    { id: 9, name: 'Revendeur Beta', mobile: '20999888', credit_limit: 300, default: false, cg_pct: 10, offline_ok: true, due: -50 }
];
for (let i = 1; i <= 1200; i++) CONTACTS.push({ id: 100 + i, name: 'Client ' + i, mobile: '5' + String(i).padStart(7, '0'), credit_limit: null, default: false, cg_pct: 0, offline_ok: true, due: 0 });

const META = () => ({
    generated_at: new Date().toISOString(),
    user: { id: 5, name: 'Caissier Test' },
    business: { id: 1, name: 'Boutique Test', logo: null, tax_number_1: '1234567/A', tax_label_1: 'MF', currency_precision: 3, quantity_precision: 2, timbre: { enabled: true, value: 1 }, order_tax: null },
    locations: [{ id: 1, name: 'Magasin Centre', landmark: 'Rue de Marseille', city: 'Tunis', state: null, zip_code: null, country: 'Tunisie', mobile: '71000000', email: null }],
    register: { open: true, id: 3 },
    default_customer_id: 1,
    unsupported: [],
    counts: { contacts: CONTACTS.length }
});

function dueOf(contact) {
    let d = contact.due + (st.balances[contact.id] || 0);
    return Math.round(d * 10000) / 10000;
}

function send(res, code, obj, headers) {
    const body = typeof obj === 'string' ? obj : JSON.stringify(obj);
    res.writeHead(code, Object.assign({ 'Content-Type': typeof obj === 'string' ? 'text/html; charset=utf-8' : 'application/json', 'Set-Cookie': 'XSRF-TOKEN=' + encodeURIComponent(st.token) + '; Path=/' }, headers || {}));
    res.end(body);
}
const sleep = (ms) => new Promise(r => setTimeout(r, ms));

const POS_PAGE = (base) => `<!doctype html><html><head><meta charset="utf-8"><title>POS en ligne (stub)</title></head><body>
<h1 id="online-pos">POS en ligne</h1><input type="hidden" id="location_id" value="1">
<script src="/offline-pos/js/dexie.min.js"></script><script src="/offline-pos/js/calc.js"></script><script src="/offline-pos/js/db.js"></script>
<script src="/offline-pos/js/net.js"></script><script src="/offline-pos/js/snapshot.js"></script><script src="/offline-pos/js/sync.js"></script><script src="/offline-pos/js/prime.js"></script>
</body></html>`;

function readBody(req) { return new Promise(r => { let b = ''; req.on('data', c => b += c); req.on('end', () => r(b)); }); }

const server = http.createServer(async (req, res) => {
    const url = new URL(req.url, 'http://x');
    const p = url.pathname;

    if (p === '/__ctl') {
        const body = JSON.parse(await readBody(req) || '{}');
        if (body.reset) st = fresh();
        if (body.mode) Object.assign(st.mode, body.mode);
        return send(res, 200, { ok: true, mode: st.mode });
    }
    if (p === '/__state') {
        return send(res, 200, { sales: [...st.sales.entries()].map(([uuid, s]) => Object.assign({ uuid }, s)), received: st.received, batches: st.batches, mode: st.mode, log: st.log });
    }

    if (p === '/pos/create') { if (st.mode.posDelayMs) await sleep(st.mode.posDelayMs); return send(res, 200, POS_PAGE()); }
    if (p === '/login') { return send(res, 200, '<h1>login</h1>'); }
    if (p === '/home') { return send(res, 200, '<h1>home</h1>'); }

    if (p === '/offline-pos-api/ping') {
        if (st.mode.ping === 'down') return req.socket.destroy();
        if (st.mode.ping === 'auth') return send(res, 401, { message: 'Unauthenticated.' });
        return send(res, 200, { ok: true, user_id: 5, business_id: 1, server_time: new Date().toISOString() });
    }

    if (p === '/offline-pos-api/snapshot') {
        if (st.mode.ping === 'down') return req.socket.destroy();
        if (st.mode.ping === 'auth') return send(res, 401, { message: 'Unauthenticated.' });
        if (st.mode.snapshotDelayMs) await sleep(st.mode.snapshotDelayMs);
        const part = url.searchParams.get('part') || 'meta';
        const after = parseInt(url.searchParams.get('after') || '0', 10);
        if (part === 'meta') return send(res, 200, META());
        if (part === 'contacts') {
            const rows = CONTACTS.filter(c => c.id > after).slice(0, 1000).map(c => Object.assign({}, c, { due: dueOf(c) }));
            return send(res, 200, { items: rows, next_after: rows.length === 1000 ? rows[rows.length - 1].id : null });
        }
        if (part === 'products') {
            const sorted = PRODUCTS.slice().sort((a, b) => a.v - b.v).filter(x => x.v > after).slice(0, 1500);
            // stock moves with sales the server already holds
            const sold = {};
            st.sales.forEach(s => s.payload.lines.forEach(l => { sold[l.variation_id] = (sold[l.variation_id] || 0) + l.quantity; }));
            const rows = sorted.map(x => Object.assign({}, x, { q: x.q === null ? null : x.q - (sold[x.v] || 0) }));
            return send(res, 200, { items: rows, next_after: rows.length === 1500 ? rows[rows.length - 1].v : null });
        }
        return send(res, 422, { error: 'unknown part' });
    }

    if (p === '/offline-pos-api/sync' && req.method === 'POST') {
        const raw = await readBody(req);
        st.log.push([Date.now(), 'sync request', (JSON.parse(raw).sales || []).map(x => x.uuid.slice(0, 6)), 'fail500 left ' + st.mode.fail500]);
        const sent = req.headers['x-xsrf-token'];
        if (st.mode.csrfOnce) { st.mode.csrfOnce = false; st.token = 'rotated-' + Math.random().toString(36).slice(2); return send(res, 419, { message: 'CSRF token mismatch.' }); }
        if (sent !== st.token) return send(res, 419, { message: 'CSRF token mismatch.' });
        if (st.mode.auth) return send(res, 401, { message: 'Unauthenticated.' });
        if (st.mode.fail500 > 0) { st.mode.fail500--; return send(res, 500, { message: 'boom' }); }
        const stateAtStart = st;
        if (st.mode.delayMs) await sleep(st.mode.delayMs);
        if (stateAtStart !== st) return req.socket.destroy();   // a test moved on (state reset) while this request slept: drop it
        const body = JSON.parse(raw);
        st.batches++;
        const results = [], touched = {};
        for (const sale of body.sales) {
            st.received.push(sale.uuid);
            if (st.mode.rejectUuids.includes(sale.uuid)) { results.push({ uuid: sale.uuid, status: 'rejected', errors: ['line 1: product not found'], warnings: [] }); continue; }
            if (st.sales.has(sale.uuid)) { const s = st.sales.get(sale.uuid); results.push({ uuid: sale.uuid, status: 'duplicate', transaction_id: s.transaction_id, invoice_no: s.invoice_no, final_total: s.payload.final_total, warnings: [] }); touched[sale.contact_id] = true; continue; }
            st.seq++;
            const rec = { transaction_id: 900 + st.seq, invoice_no: 'FAC2026/' + String(st.seq).padStart(5, '0'), payload: sale };
            st.sales.set(sale.uuid, rec);
            const paid = sale.payments.reduce((a, x) => a + x.amount, 0);
            st.balances[sale.contact_id] = (st.balances[sale.contact_id] || 0) + (sale.final_total - (paid - sale.change_return));
            results.push({ uuid: sale.uuid, status: 'created', transaction_id: rec.transaction_id, invoice_no: rec.invoice_no, final_total: sale.final_total, warnings: [] });
            touched[sale.contact_id] = true;
        }
        const balances = {};
        Object.keys(touched).forEach(id => { balances[id] = dueOf(CONTACTS.find(c => c.id === parseInt(id, 10))); });
        if (st.mode.gatewayAfterProcess > 0) { st.mode.gatewayAfterProcess--; return send(res, 504, { message: 'Gateway Time-out' }); }   // saved, proxy gave up
        if (st.mode.dropAfterProcess > 0) { st.mode.dropAfterProcess--; return req.socket.destroy(); }   // processed, answer lost
        return send(res, 200, { ok: true, results, balances });
    }

    // static files from public/
    let file = path.join(PUBLIC, decodeURIComponent(p));
    if (!file.startsWith(PUBLIC)) { res.writeHead(403); return res.end(); }
    if (fs.existsSync(file) && fs.statSync(file).isDirectory()) file = path.join(file, 'index.html');
    if (fs.existsSync(file)) {
        res.writeHead(200, { 'Content-Type': MIME[path.extname(file)] || 'application/octet-stream', 'Cache-Control': 'no-cache' });
        return fs.createReadStream(file).pipe(res);
    }
    res.writeHead(404); res.end('not found');
});
server.listen(PORT, '127.0.0.1', () => console.log('mock listening ' + PORT));
