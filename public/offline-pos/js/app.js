/*
 * Offline POS - the sale screen.
 *
 * Everything the cashier does is written to IndexedDB as it happens:
 *  - the cart is a "draft" saved after every change, so a refresh, a crash or a closed tab loses nothing;
 *  - "Encaisser" puts the sale in the outbox, lowers the local stock and removes the draft in ONE
 *    IndexedDB transaction: either all of it happened or none of it;
 *  - the sync engine (sync.js) sends the outbox to the server whenever it can.
 */
(function () {
    'use strict';

    var OPOS = self.OPOS, db = OPOS.db, store = OPOS.store, calc = OPOS.calc, net = OPOS.net, bus = OPOS.bus,
        snap = OPOS.snapshot, sync = OPOS.sync, receipt = OPOS.receipt, esc = receipt.esc;

    function $(sel) { return document.querySelector(sel); }

    function emptyCart() {
        return { lines: [], discount_type: 'fixed', discount_raw: '', contact_id: null, tendered_raw: '', note: '' };
    }

    var S = {
        meta: null, locationId: null, primed: {},
        catalog: [], byVariation: {}, contacts: [], contactsById: {}, pending: [],
        cart: emptyCart(), tab: null, till: null,
        net: 'wait', syncState: { status: 'idle' }, results: [], active: 0,
        printAuto: true, priming: false, busy: false, restored: false
    };

    // ---- small helpers ----------------------------------------------------------------------------
    function precision() { return S.meta ? S.meta.business.currency_precision : 3; }
    function money(n) { return calc.fmt(n, precision()); }
    function qtyText(n) { return calc.fmt(n, n % 1 === 0 ? 0 : 3); }
    function customer() { return S.contactsById[S.cart.contact_id] || null; }
    function cgPct() { var c = customer(); return c ? c.cg_pct : 0; }
    function orderTax() { return S.meta.business.order_tax; }
    function timbre() { var t = S.meta.business.timbre; return t && t.enabled ? t.value : 0; }

    function pendingFor(contactId) {
        return S.pending.filter(function (r) { return r.contact_id === contactId; }).map(function (r) { return r.sale; });
    }

    var banners = {};
    function setBanner(id, cls, html) {
        if (html === null) delete banners[id]; else banners[id] = { cls: cls, html: html };
        $('#banners').innerHTML = Object.keys(banners).map(function (k) {
            return '<div class="banner banner-' + banners[k].cls + '">' + banners[k].html + '</div>';
        }).join('');
    }

    // ---- modal -------------------------------------------------------------------------------------
    var modalCancel = null;
    function showModal(bodyEl, buttons, onCancel) {
        var body = $('#modal-body'), actions = $('#modal-actions');
        body.innerHTML = '';
        if (typeof bodyEl === 'string') body.innerHTML = bodyEl; else body.appendChild(bodyEl);
        actions.innerHTML = '';
        buttons.forEach(function (b) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn' + (b.primary ? ' btn-primary' : '');
            btn.textContent = b.label;
            btn.addEventListener('click', function () { if (b.keepOpen !== true) closeModal(); if (b.onClick) b.onClick(); });
            actions.appendChild(btn);
            if (b.primary) setTimeout(function () { btn.focus(); }, 0);
        });
        modalCancel = onCancel || null;
        $('#modal').hidden = false;
    }

    function closeModal() {
        $('#modal').hidden = true;
        $('#modal-body').innerHTML = '';
        modalCancel = null;
    }

    function confirmBox(html, okLabel) {
        return new Promise(function (resolve) {
            showModal('<p>' + html + '</p>', [
                { label: 'Annuler', onClick: function () { resolve(false); } },
                { label: okLabel || 'Continuer', primary: true, onClick: function () { resolve(true); } }
            ], function () { resolve(false); });
        });
    }

    function notice(html) {
        return new Promise(function (resolve) {
            showModal('<p>' + html + '</p>', [{ label: 'OK', primary: true, onClick: resolve }], resolve);
        });
    }

    // ---- connectivity and status -------------------------------------------------------------------
    function checkConnectivity() {
        return net.ping().then(function () { S.net = 'online'; }, function (e) { S.net = e.kind === 'auth' ? 'auth' : 'offline'; })
            .then(function () { renderStatus(); return S.net; });
    }

    function renderStatus() {
        var pill = $('#net-pill');
        var label = 'Vérification…', cls = 'pill-wait';
        if (S.syncState.status === 'syncing') { label = 'Synchronisation…'; cls = 'pill-warn'; }
        else if (S.net === 'online') { label = 'En ligne'; cls = 'pill-ok'; }
        else if (S.net === 'auth') { label = 'Session expirée'; cls = 'pill-warn'; }
        else if (S.net === 'offline') { label = 'Hors ligne'; cls = 'pill-off'; }
        pill.textContent = label;
        pill.className = 'pill ' + cls;

        var pending = S.pending.length;
        var c = $('#pending-count');
        c.textContent = pending;
        c.className = 'count' + (pending ? ' has' : '');

        if (S.net === 'auth') {
            setBanner('auth', 'warn', 'Votre session a expiré. Les ventes restent enregistrées sur ce poste. <a href="../login">Se reconnecter</a> pour les envoyer.');
        } else {
            setBanner('auth', 'info', null);
        }
        if (S.net === 'offline' && pending > 0) {
            setBanner('pending', 'info', pending + ' vente(s) en attente d\'envoi : elles partiront automatiquement dès le retour de la connexion.');
        } else {
            setBanner('pending', 'info', null);
        }
        db.outbox.where('status').equals('rejected').count().then(function (n) {
            setBanner('rejected', 'bad', n ? n + ' vente(s) refusée(s) par le serveur. <a href="#" id="open-rejected">Voir le détail</a>' : null);
        });
    }

    // ---- data loading -------------------------------------------------------------------------------
    function reloadPending() {
        return db.outbox.where('status').anyOf('queued', 'sending').toArray().then(function (rows) { S.pending = rows; });
    }

    function loadLocationData() {
        return Promise.all([snap.loadCatalog(S.locationId), db.contacts.toArray()]).then(function (r) {
            S.catalog = r[0];
            S.byVariation = {};
            S.catalog.forEach(function (p) { S.byVariation[p.v] = p; });
            S.contacts = r[1].map(function (c) { c._k = (c.name + ' ' + (c.mobile || '')).toLowerCase(); return c; });
            S.contactsById = {};
            S.contacts.forEach(function (c) { S.contactsById[c.id] = c; });
        });
    }

    function fillLocations() {
        var sel = $('#location');
        var locs = S.meta.locations.filter(function (l) { return S.primed[l.id]; });
        sel.innerHTML = locs.map(function (l) {
            return '<option value="' + l.id + '"' + (l.id === S.locationId ? ' selected' : '') + '>' + esc(l.name) + '</option>';
        }).join('');
        sel.disabled = locs.length < 2 || S.cart.lines.length > 0;
    }

    // ---- tab identity (a refresh keeps the cart; two tabs do not share one) ---------------------------
    function newTabId() { return Array.prototype.map.call(store.randomBytes(6), function (b) { return (b + 256).toString(16).slice(1); }).join(''); }

    function claimTab() {
        return new Promise(function (resolve) {
            var stored = null;
            try { stored = sessionStorage.getItem('opos-tab'); } catch (e) { /* private mode */ }
            if (!navigator.locks) { S.tab = stored || newTabId(); return resolve(); }
            // After a refresh the previous page may still hold its lock for a few ms: wait for it before
            // deciding this is a duplicated tab (same sessionStorage, lock really held) and taking a new id.
            function attempt(id, triesLeft) {
                navigator.locks.request('opos-tab-' + id, { ifAvailable: true }, function (lock) {
                    if (!lock) {
                        if (triesLeft > 0) { setTimeout(function () { attempt(id, triesLeft - 1); }, 80); return; }
                        if (stored && id === stored) { attempt(newTabId(), 0); return; }
                        S.tab = id; resolve(); return;   // cannot happen with a fresh id; keep going anyway
                    }
                    S.tab = id;
                    try { sessionStorage.setItem('opos-tab', id); } catch (e) { /* ignore */ }
                    resolve();
                    return new Promise(function () {});   // hold the lock until this tab is closed
                });
            }
            attempt(stored || newTabId(), stored ? 10 : 0);
        });
    }

    function aliveTabs() {
        if (!navigator.locks || !navigator.locks.query) return Promise.resolve([]);
        return navigator.locks.query().then(function (q) {
            return (q.held || []).map(function (l) { return l.name; })
                .filter(function (n) { return n.indexOf('opos-tab-') === 0; })
                .map(function (n) { return n.slice(9); });
        });
    }

    // ---- draft ----------------------------------------------------------------------------------------
    // Throttle, not debounce: the first change is written within 40 ms and keeps being written while the
    // cashier types or a scanner bursts, instead of waiting for a pause that may never come.
    var draftTimer = null;
    function scheduleDraftSave() {
        if (draftTimer) return;
        draftTimer = setTimeout(function () { draftTimer = null; flushDraft(); }, 40);
    }

    function cartIsBlank() {
        var c = S.cart;
        return c.lines.length === 0 && !c.discount_raw && !c.tendered_raw && !c.note;
    }

    function flushDraft() {
        if (draftTimer) { clearTimeout(draftTimer); draftTimer = null; }
        if (!S.tab) return Promise.resolve();
        if (cartIsBlank()) return store.deleteDraft(S.tab);
        var cart = JSON.parse(JSON.stringify(S.cart));
        cart.location_id = S.locationId;
        return store.saveDraft(S.tab, cart);
    }

    function restoreDraft() {
        return store.loadDraft(S.tab).then(function (d) {
            if (d) return d;
            return aliveTabs().then(function (alive) {
                return store.findOrphanDraft(alive).then(function (orphan) {
                    if (!orphan) return null;
                    return store.saveDraft(S.tab, orphan.cart).then(function () { return store.deleteDraft(orphan.tab); }).then(function () { return orphan; });
                });
            });
        }).then(function (d) {
            if (!d || !d.cart || !d.cart.lines || !d.cart.lines.length) return;
            if (d.cart.location_id && d.cart.location_id !== S.locationId && S.primed[d.cart.location_id]) {
                S.locationId = d.cart.location_id;
                return loadLocationData().then(function () { applyDraft(d); });
            }
            applyDraft(d);
        });
    }

    function applyDraft(d) {
        var c = d.cart;
        S.cart = {
            lines: c.lines, discount_type: c.discount_type || 'fixed', discount_raw: c.discount_raw || '',
            contact_id: c.contact_id, tendered_raw: c.tendered_raw || '', note: c.note || ''
        };
        S.restored = true;
        setBanner('restored', 'info', 'Vente en cours restaurée (' + c.lines.length + ' article(s)). <a href="#" id="dismiss-restored">OK</a>');
    }

    // ---- cart actions ----------------------------------------------------------------------------------
    function changed() {
        render();
        scheduleDraftSave();
    }

    function addProduct(product) {
        calc.addToCart(S.cart, product, cgPct(), 1);
        $('#search').value = '';
        S.results = [];
        renderResults();
        changed();
        $('#search').focus();
    }

    function setCustomer(id) {
        S.cart.contact_id = id;
        calc.repriceCart(S.cart, S.byVariation, cgPct());
        $('#customer-results').hidden = true;
        changed();
    }

    function currentTotals() {
        var lines = S.cart.lines;
        if (!lines.length) return { t: { total_before_tax: 0, discount: 0, tax: 0, final_total: 0 }, discount: null, error: null };
        var before = 0;
        lines.forEach(function (l) { before += calc.lineTotal(l); });
        var cd = calc.cleanDiscount(S.cart.discount_type, S.cart.discount_raw, before);
        var t = calc.totals({ lines: lines, discount: cd.discount }, orderTax() ? orderTax().amount : 0, timbre());
        t.final_total = calc.round(t.final_total, precision());   // the figure shown, taken and printed
        return { t: t, discount: cd.discount, error: cd.error };
    }

    function effectiveTendered(finalTotal) {
        var raw = String(S.cart.tendered_raw || '').trim();
        if (raw === '') return finalTotal;     // empty = exact cash
        return calc.parseNum(raw);
    }

    // ---- render ----------------------------------------------------------------------------------------
    function render() {
        renderCart();
        renderTotals();
        renderCustomer();
        fillLocations();
        renderStatus();
    }

    function renderResults() {
        var ul = $('#results');
        var hint = $('#results-hint');
        if (!S.results.length) {
            ul.innerHTML = '';
            hint.textContent = $('#search').value.trim() ? 'Aucun produit trouvé.' : S.catalog.length + ' produits disponibles hors ligne. Scannez un code-barres ou tapez un nom.';
            return;
        }
        hint.textContent = '';
        ul.innerHTML = S.results.map(function (p, i) {
            var price = calc.unitPrices(p, cgPct()).unit_price_inc_tax;
            var stock = p.es ? '<span class="' + (p.q <= 0 ? 'low' : '') + '">stock ' + esc(qtyText(p.q)) + '</span>' : 'sans stock';
            return '<li data-v="' + p.v + '" class="' + (i === S.active ? 'active' : '') + '"><div><div class="name">' + esc(p.n) + '</div>' +
                '<div class="meta">' + esc(p.s || '') + (p.s ? ' · ' : '') + stock + '</div></div>' +
                '<div class="price">' + esc(money(price)) + '</div></li>';
        }).join('');
    }

    function renderCart() {
        var body = $('#cart-body');
        $('#cart-empty').hidden = S.cart.lines.length > 0;
        body.innerHTML = S.cart.lines.map(function (l, i) {
            var p = S.byVariation[l.variation_id];
            var warn = '';
            if (l.stock_managed && p && p.q - l.quantity < 0) warn = '<span class="line-warn">Stock insuffisant (' + esc(qtyText(p.q)) + ' dispo.)</span>';
            return '<tr data-i="' + i + '"><td class="line-name">' + esc(l.name) + '<small>' + esc(l.sku) + '</small>' + warn + '</td>' +
                '<td class="num"><span class="qty"><button type="button" data-act="dec" aria-label="Moins">−</button>' +
                '<input data-act="qty" inputmode="decimal" value="' + esc(qtyText(l.quantity)) + '" aria-label="Quantité">' +
                '<button type="button" data-act="inc" aria-label="Plus">+</button></span></td>' +
                '<td class="num">' + esc(money(l.unit_price_inc_tax)) + '</td>' +
                '<td class="num"><b>' + esc(money(calc.lineTotal(l))) + '</b></td>' +
                '<td><button type="button" class="rm" data-act="rm" aria-label="Retirer">✕</button></td></tr>';
        }).join('');
    }

    function renderTotals() {
        var r = currentTotals(), t = r.t;
        $('#t-before').textContent = money(t.total_before_tax);
        $('#row-discount').hidden = !(t.discount > 0);
        $('#t-discount').textContent = '-' + money(t.discount);
        $('#row-tax').hidden = !(t.tax > 0);
        $('#t-tax-label').textContent = S.meta.business.timbre && S.meta.business.timbre.enabled ? 'Timbre fiscal / taxe' : 'Taxe';
        $('#t-tax').textContent = money(t.tax);
        $('#t-final').textContent = money(t.final_total);
        var err = $('#discount-error');
        err.hidden = !r.error;
        err.textContent = r.error || '';

        var tendered = effectiveTendered(t.final_total);
        var res = $('#pay-result');
        $('#tendered').placeholder = S.cart.lines.length ? money(t.final_total) : '0';
        if (!S.cart.lines.length) { res.innerHTML = ''; }
        else if (Number.isNaN(tendered)) { res.innerHTML = '<span class="due">Montant invalide</span>'; }
        else {
            var st = calc.settle(t.final_total, tendered);
            res.innerHTML = st.change_return > 0 ? '<span class="change">Rendu : ' + esc(money(st.change_return)) + '</span>'
                : st.due > 0 ? '<span class="due">Reste à payer (crédit) : ' + esc(money(st.due)) + '</span>' : '';
        }
        $('#btn-checkout').disabled = !S.cart.lines.length || !!r.error;
        $('#btn-credit').disabled = !S.cart.lines.length || !!r.error;
    }

    function renderCustomer() {
        var c = customer();
        var input = $('#customer-search');
        if (document.activeElement !== input) input.value = c ? c.name : '';
        var info = $('#customer-info');
        if (!c) { info.textContent = 'Choisissez un client.'; return; }
        var pend = pendingFor(c.id);
        var est = calc.projectedBalance(c.due, pend);
        var html = 'Solde estimé : <b>' + esc(money(est)) + '</b>';
        if (pend.length) html += ' <span>(serveur ' + esc(money(c.due)) + ' + ' + pend.length + ' vente(s) en attente)</span>';
        else html += ' <span>(au ' + esc(snapshotDate()) + ')</span>';
        if (c.credit_limit > 0) {
            var over = est > c.credit_limit;
            html += ' · Plafond : ' + (over ? '<span class="bad">' : '') + esc(money(c.credit_limit)) + (over ? ' dépassé</span>' : '');
        }
        if (c.cg_pct) html += ' · Tarif groupe ' + (c.cg_pct > 0 ? '+' : '') + c.cg_pct + ' %';
        info.innerHTML = html;
    }

    var snapshotAt = 0;
    function snapshotDate() {
        var d = new Date(snapshotAt);
        return isNaN(d.getTime()) ? '?' : receipt.dateText(d.toISOString());
    }

    // ---- events ----------------------------------------------------------------------------------------
    function wire() {
        var search = $('#search');
        search.addEventListener('input', function () {
            S.results = calc.searchProducts(S.catalog, search.value, 30);
            S.active = 0;
            renderResults();
        });
        search.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' && S.results.length) { S.active = Math.min(S.active + 1, S.results.length - 1); renderResults(); e.preventDefault(); }
            else if (e.key === 'ArrowUp' && S.results.length) { S.active = Math.max(S.active - 1, 0); renderResults(); e.preventDefault(); }
            else if (e.key === 'Enter') { if (S.results[S.active]) addProduct(S.results[S.active]); e.preventDefault(); }
            else if (e.key === 'Escape') { search.value = ''; S.results = []; renderResults(); }
        });
        $('#results').addEventListener('click', function (e) {
            var li = e.target.closest('li[data-v]');
            if (li && S.byVariation[li.dataset.v]) addProduct(S.byVariation[li.dataset.v]);
        });

        $('#cart-body').addEventListener('click', function (e) {
            var btn = e.target.closest('[data-act]');
            if (!btn || btn.tagName === 'INPUT') return;
            var tr = btn.closest('tr'), line = S.cart.lines[+tr.dataset.i];
            if (!line) return;
            if (btn.dataset.act === 'rm') S.cart.lines.splice(+tr.dataset.i, 1);
            else if (btn.dataset.act === 'inc') line.quantity = calc.round(line.quantity + 1, 4);
            else if (btn.dataset.act === 'dec' && line.quantity > 1) line.quantity = calc.round(line.quantity - 1, 4);
            changed();
        });
        $('#cart-body').addEventListener('change', function (e) {
            if (e.target.dataset.act !== 'qty') return;
            var line = S.cart.lines[+e.target.closest('tr').dataset.i];
            var q = calc.cleanQuantity(e.target.value, line.allow_decimal);
            if (!Number.isNaN(q)) line.quantity = q;
            changed();
        });

        $('#discount-type').addEventListener('change', function (e) { S.cart.discount_type = e.target.value; changed(); });
        $('#discount-amount').addEventListener('input', function (e) { S.cart.discount_raw = e.target.value; renderTotals(); scheduleDraftSave(); });
        $('#tendered').addEventListener('input', function (e) { S.cart.tendered_raw = e.target.value; renderTotals(); scheduleDraftSave(); });
        $('#tendered').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); checkout(false); } });
        $('#note').addEventListener('input', function (e) { S.cart.note = e.target.value; scheduleDraftSave(); });

        var cs = $('#customer-search');
        function showCustomers() {
            var term = cs.value.trim().toLowerCase();
            var list = S.contacts.filter(function (c) { return !term || c._k.indexOf(term) !== -1; }).slice(0, 25);
            var ul = $('#customer-results');
            ul.innerHTML = list.map(function (c) {
                return '<li data-id="' + c.id + '" class="' + (c.offline_ok ? '' : 'disabled') + '"><div><div class="name">' + esc(c.name) + '</div>' +
                    '<div class="meta">' + esc(c.mobile || '') + (c.offline_ok ? '' : ' · indisponible hors ligne') + '</div></div></li>';
            }).join('');
            ul.hidden = list.length === 0;
        }
        cs.addEventListener('focus', function () { cs.select(); showCustomers(); });
        cs.addEventListener('input', showCustomers);
        cs.addEventListener('blur', function () { setTimeout(function () { $('#customer-results').hidden = true; renderCustomer(); }, 150); });
        $('#customer-results').addEventListener('mousedown', function (e) {
            var li = e.target.closest('li[data-id]');
            if (!li || li.classList.contains('disabled')) return;
            setCustomer(parseInt(li.dataset.id, 10));
            $('#search').focus();
        });

        $('#btn-checkout').addEventListener('click', function () { checkout(false); });
        $('#btn-credit').addEventListener('click', function () { checkout(true); });
        $('#btn-clear').addEventListener('click', function () {
            if (!S.cart.lines.length) return;
            confirmBox('Vider la vente en cours ?', 'Vider').then(function (ok) {
                if (!ok) return;
                var keep = S.cart.contact_id;
                S.cart = emptyCart();
                S.cart.contact_id = keep;
                changed();
            });
        });
        $('#btn-sync').addEventListener('click', manualSync);
        $('#btn-queue').addEventListener('click', openQueue);

        $('#location').addEventListener('change', function (e) {
            S.locationId = parseInt(e.target.value, 10);
            store.kvSet('last_location', S.locationId);
            loadLocationData().then(function () { S.results = []; renderResults(); render(); });
        });

        document.addEventListener('click', function (e) {
            if (e.target.id === 'open-rejected') { e.preventDefault(); openQueue(); }
            if (e.target.id === 'dismiss-restored') { e.preventDefault(); setBanner('restored', 'info', null); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'F2') { e.preventDefault(); $('#search').focus(); }
            else if (e.key === 'F9') { e.preventDefault(); if (!$('#modal').hidden) return; checkout(false); }
            else if (e.key === 'Escape' && !$('#modal').hidden) { var cb = modalCancel; closeModal(); if (cb) cb(); }
        });

        // whatever happens to the page, the draft must already be on disk
        window.addEventListener('pagehide', flushDraft);
        document.addEventListener('visibilitychange', function () { if (document.hidden) flushDraft(); });
        window.addEventListener('online', function () { checkConnectivity(); });
        window.addEventListener('offline', function () { S.net = 'offline'; renderStatus(); });

        bus.on('sync:state', function (st) { S.syncState = st; if (st.status === 'auth') S.net = 'auth'; renderStatus(); });
        bus.on('outbox:changed', function (d) {
            // fresh server balances for the customers just settled, applied before the pending list shrinks
            if (d && d.balances) Object.keys(d.balances).forEach(function (id) { var c = S.contactsById[id]; if (c) c.due = d.balances[id]; });
            reloadPending().then(render);
        });
        bus.on('sync:done', function (t) { if (t && t.synced > 0) refreshSnapshot(true); });
    }

    // ---- checkout ----------------------------------------------------------------------------------------
    function checkout(asCredit) {
        if (S.busy || !S.cart.lines.length) return;
        var r = currentTotals();
        if (r.error) return;
        var cust = customer();
        if (!cust) { notice('Choisissez un client avant d\'encaisser.'); return; }
        if (!cust.offline_ok) { notice('Ce client ne peut pas être servi hors ligne (tarif spécifique). Choisissez un autre client ou attendez la connexion.'); return; }

        var final = r.t.final_total;
        var tendered = asCredit ? 0 : effectiveTendered(final);
        if (Number.isNaN(tendered) || tendered < 0) { notice('Montant reçu invalide.'); return; }
        var st = calc.settle(final, tendered);

        var warnings = [];
        S.cart.lines.forEach(function (l) {
            var p = S.byVariation[l.variation_id];
            if (l.stock_managed && p && p.q - l.quantity < 0) warnings.push('Stock insuffisant : <b>' + esc(l.name) + '</b> (' + esc(qtyText(p.q)) + ' disponible).');
        });
        if (st.due > 0) {
            if (cust.default) warnings.push('Vente à crédit pour le client comptoir : il ne sera pas possible de suivre cette dette.');
            var est = calc.projectedBalance(cust.due, pendingFor(cust.id));
            if (calc.creditExceeded(cust.credit_limit, est, st.due)) warnings.push('Le plafond de crédit de ' + esc(cust.name) + ' (' + esc(money(cust.credit_limit)) + ') sera dépassé.');
        }

        var go = warnings.length ? confirmBox(warnings.join('<br>') + '<br><br>Enregistrer la vente quand même ?', 'Enregistrer') : Promise.resolve(true);
        go.then(function (ok) { if (ok) finalize(r, st, tendered, cust); });
    }

    function finalize(r, st, tendered, cust) {
        S.busy = true;
        var cart = S.cart;
        var uuid = calc.uuid4(store.randomBytes);
        var createdAt = new Date().toISOString();
        var lines = cart.lines.map(function (l) {
            return { product_id: l.product_id, variation_id: l.variation_id, quantity: l.quantity, unit_price: l.unit_price, unit_price_inc_tax: l.unit_price_inc_tax };
        });
        var row;

        db.transaction('rw', db.kv, db.outbox, db.products, db.drafts, function () {
            return store.tillCode().then(function (till) {
                return store.nextSeq().then(function (seq) {
                    var ref = calc.localRef(till, seq);
                    var sale = {
                        uuid: uuid, local_ref: ref, created_at: createdAt,
                        location_id: S.locationId, contact_id: cust.id,
                        tax_rate_id: orderTax() ? orderTax().id : null,
                        lines: lines, discount: r.discount,
                        payments: st.payments, change_return: st.change_return,
                        final_total: r.t.final_total, note: String(cart.note || '').trim()
                    };
                    var view = {
                        ref: ref, created_at: createdAt, cashier: S.meta.user.name, location_id: S.locationId,
                        customer: { name: cust.name },
                        lines: cart.lines.map(function (l) { return { name: l.name, quantity: l.quantity, unit: l.unit, unit_price_inc_tax: l.unit_price_inc_tax }; }),
                        totals: r.t, tendered: tendered, change_return: st.change_return, due: st.due, precision: precision()
                    };
                    row = {
                        uuid: uuid, status: 'queued', created_ms: Date.now(), user_id: S.meta.user.id, business_id: S.meta.business.id,
                        location_id: S.locationId, contact_id: cust.id, local_ref: ref, attempts: 0, next_try_ms: 0,
                        sale: sale, view: view
                    };
                    return db.outbox.put(row);
                });
            }).then(function () {
                return Promise.all(lines.map(function (l) {
                    var p = S.byVariation[l.variation_id];
                    if (!p || !p.es) return null;
                    return db.products.get([S.locationId, l.variation_id]).then(function (rec) {
                        if (rec && rec.q !== null) return db.products.update([S.locationId, l.variation_id], { q: calc.round(rec.q - l.quantity, 4) });
                    });
                }));
            }).then(function () { return db.drafts.delete(S.tab); });
        }).then(function () {
            lines.forEach(function (l) {
                var p = S.byVariation[l.variation_id];
                if (p && p.es && p.q !== null) p.q = calc.round(p.q - l.quantity, 4);
            });
            var keep = cart.contact_id;
            S.cart = emptyCart();
            S.cart.contact_id = keep;
            S.pending.push(row);
            S.busy = false;
            setBanner('restored', 'info', null);
            render();
            bus.emit('outbox:enqueued', {});
            showTicket(row);
        }, function (err) {
            S.busy = false;
            notice('La vente n\'a pas pu être enregistrée sur ce poste (' + esc(err && err.message ? err.message : 'erreur de stockage') + '). Rien n\'a été débité : réessayez.');
        });
    }

    // ---- ticket --------------------------------------------------------------------------------------------
    function printHtml(html) {
        var f = document.createElement('iframe');
        f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
        f.srcdoc = html;
        f.onload = function () {
            try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) { /* the preview stays available */ }
            // printing moves the focus into the hidden frame: give it back, so Enter still means "Nouvelle vente"
            var primary = document.querySelector('#modal-actions .btn-primary');
            if (primary && !$('#modal').hidden) primary.focus(); else if (document.activeElement === f) $('#search').focus();
            setTimeout(function () { if (f.parentNode) f.parentNode.removeChild(f); }, 60000);
        };
        document.body.appendChild(f);
    }

    function ticketHtml(row) {
        var view = JSON.parse(JSON.stringify(row.view));
        if (row.server) view.server = row.server;
        return receipt.buildTicketHtml(view, S.meta);
    }

    function showTicket(row) {
        var html = ticketHtml(row);
        var wrap = document.createElement('div');
        wrap.innerHTML = '<h3>Vente enregistrée</h3><p class="small-note">Réf. <b>' + esc(row.local_ref) + '</b> — elle sera envoyée au serveur automatiquement.</p>' +
            '<iframe id="ticket-preview" title="Ticket" style="width:100%;height:380px;border:1px solid #dde2ea;border-radius:6px"></iframe>' +
            '<label class="small-note"><input type="checkbox" id="print-auto"> Imprimer automatiquement</label>';
        showModal(wrap, [
            { label: 'Imprimer', onClick: function () { printHtml(html); }, keepOpen: true },
            { label: 'Nouvelle vente (Entrée)', primary: true, onClick: function () { $('#search').focus(); } }
        ], function () { $('#search').focus(); });
        document.getElementById('ticket-preview').srcdoc = html;
        var chk = document.getElementById('print-auto');
        chk.checked = S.printAuto;
        chk.addEventListener('change', function () { S.printAuto = chk.checked; store.kvSet('print_auto', S.printAuto); });
        if (S.printAuto) printHtml(html);
    }

    // ---- queue ---------------------------------------------------------------------------------------------
    var statusLabel = { queued: 'En attente', sending: 'Envoi…', synced: 'Envoyée', rejected: 'Refusée' };

    function openQueue() {
        db.outbox.orderBy('created_ms').reverse().limit(80).toArray().then(function (rows) {
            var wrap = document.createElement('div');
            var html = '<h3>Ventes de ce poste</h3>';
            if (!rows.length) html += '<p class="empty">Aucune vente enregistrée hors ligne.</p>';
            else {
                html += '<table class="queue"><thead><tr><th>Réf.</th><th>Heure</th><th>Client</th><th class="num">Total</th><th>État</th><th></th></tr></thead><tbody>';
                rows.forEach(function (r) {
                    var detail = '';
                    if (r.status === 'rejected') detail = '<div class="line-warn">' + esc((r.errors || []).join(' · ') || r.last_error) + '</div>';
                    else if (r.status === 'queued' && r.last_error) detail = '<div class="small-note">Dernier essai : ' + esc(r.last_error) + '</div>';
                    else if (r.status === 'synced') detail = '<div class="small-note">Facture ' + esc(r.server && r.server.invoice_no ? r.server.invoice_no : '') + (r.warnings && r.warnings.length ? ' · ⚠ ' + esc(r.warnings.join(' · ')) : '') + '</div>';
                    html += '<tr data-uuid="' + esc(r.uuid) + '"><td>' + esc(r.local_ref) + '</td><td>' + esc(receipt.dateText(r.sale.created_at)) + '</td>' +
                        '<td>' + esc(r.view.customer.name) + '</td><td class="num">' + esc(money(r.sale.final_total)) + '</td>' +
                        '<td><span class="chip chip-' + r.status + '">' + statusLabel[r.status] + '</span>' + detail + '</td><td class="num">' +
                        '<button type="button" class="btn" data-q="print">Ticket</button>' +
                        (r.status === 'rejected' ? ' <button type="button" class="btn" data-q="retry">Réessayer</button> <button type="button" class="btn" data-q="discard">Supprimer</button>' : '') +
                        '</td></tr>';
                });
                html += '</tbody></table>';
            }
            wrap.innerHTML = html;
            wrap.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-q]');
                if (!btn) return;
                var uuid = btn.closest('tr').dataset.uuid;
                var row = rows.filter(function (r) { return r.uuid === uuid; })[0];
                if (btn.dataset.q === 'print') printHtml(ticketHtml(row));
                else if (btn.dataset.q === 'retry') sync.retryRejected(uuid).then(function () { closeModal(); });
                else if (btn.dataset.q === 'discard') {
                    closeModal();
                    confirmBox('Supprimer définitivement la vente <b>' + esc(row.local_ref) + '</b> de ce poste ? Elle n\'a PAS été enregistrée sur le serveur.', 'Supprimer').then(function (ok) {
                        if (ok) sync.discardRejected(uuid);
                    });
                }
            });
            showModal(wrap, [{ label: 'Fermer', primary: true }]);
        });
    }

    function manualSync() {
        var btn = $('#btn-sync');
        btn.disabled = true;
        checkConnectivity().then(function (state) {
            if (state !== 'online') {
                btn.disabled = false;
                notice(state === 'auth' ? 'Session expirée : reconnectez-vous pour synchroniser.' : 'Pas de connexion au serveur pour le moment.');
                return;
            }
            return sync.syncNow({ force: true }).then(function (res) {
                btn.disabled = false;
                return reloadPending().then(function () {
                    render();
                    if (res.status === 'idle' && S.pending.length === 0) refreshSnapshot(true);
                });
            });
        });
    }

    // ---- snapshot refresh -------------------------------------------------------------------------------------
    function primeNow(onProgress) {
        if (S.priming) return Promise.resolve(false);
        S.priming = true;
        return (navigator.locks ? navigator.locks.request('opos-prime', { ifAvailable: true }, function (lock) {
            return lock ? snap.prime({ locationId: S.locationId, onProgress: onProgress }) : null;
        }) : snap.prime({ locationId: S.locationId, onProgress: onProgress })).then(function (res) {
            S.priming = false;
            return !!res;
        }, function (err) { S.priming = false; throw err; });
    }

    function refreshSnapshot(force) {
        if (S.net !== 'online' || S.priming) return Promise.resolve();
        return snap.needsPrime(S.locationId).then(function (stale) {
            if (!stale && !force) return;
            return reloadPending().then(function () {
                if (S.pending.length) return;   // never overwrite local figures while sales are still waiting to leave
                setBanner('prime', 'info', 'Mise à jour des produits et des clients…');
                return primeNow(function (p) {
                    if (p.stage === 'products') setBanner('prime', 'info', 'Mise à jour des produits… ' + (p.done || 0));
                    else if (p.stage === 'contacts') setBanner('prime', 'info', 'Mise à jour des clients… ' + (p.done || 0));
                }).then(function (done) {
                    setBanner('prime', 'info', null);
                    if (!done) return;
                    return readMeta().then(loadLocationData).then(function () { render(); renderResults(); });
                });
            });
        }).catch(function () { setBanner('prime', 'info', null); });
    }

    function readMeta() {
        return Promise.all([store.kvGet('meta', null), store.kvGet('primed', {}), store.kvGet('snapshot_at', 0)]).then(function (r) {
            S.meta = r[0]; S.primed = r[1]; snapshotAt = r[2];
        });
    }

    // ---- first run (no local data yet) ----------------------------------------------------------------------------
    function showEmptyState() {
        $('#app').hidden = true;
        $('#empty-state').hidden = false;
        $('#btn-first-prime').addEventListener('click', function () {
            var status = $('#first-prime-status');
            status.textContent = 'Préparation en cours…';
            net.getJson('snapshot?part=meta', 20000).then(function (meta) {
                var first = meta.locations[0];
                if (!first) throw new net.NetError('forbidden', 403, 'no location');
                S.locationId = first.id;
                return snap.prime({
                    locationId: first.id,
                    onProgress: function (p) { status.textContent = 'Téléchargement : ' + p.stage + ' ' + (p.done || ''); }
                });
            }).then(function () { location.reload(); }, function (err) {
                status.textContent = err.kind === 'auth' ? 'Connectez-vous d\'abord, puis recommencez.' : 'Impossible pour le moment (' + err.kind + ').';
            });
        });
    }

    // ---- start -------------------------------------------------------------------------------------------------------
    function init() {
        return Promise.all([readMeta(), store.kvGet('last_location', null), store.kvGet('print_auto', true), store.tillCode()]).then(function (r) {
            S.printAuto = r[2];
            S.till = r[3];
            if (!S.meta || !Object.keys(S.primed).length) { showEmptyState(); return; }

            var ids = Object.keys(S.primed).map(Number).filter(function (id) { return S.meta.locations.some(function (l) { return l.id === id; }); });
            if (!ids.length) { showEmptyState(); return; }
            S.locationId = ids.indexOf(r[1]) > -1 ? r[1] : ids[0];

            $('#biz').textContent = S.meta.business.name;

            return claimTab()
                .then(loadLocationData)
                .then(reloadPending)
                .then(function () {
                    S.cart.contact_id = S.meta.default_customer_id && S.contactsById[S.meta.default_customer_id] ? S.meta.default_customer_id : null;
                    return restoreDraft();
                })
                .then(function () {
                    var warn = [];
                    if (!S.meta.register.open) warn.push('Aucune caisse n\'était ouverte lors de la dernière préparation : pensez à ouvrir la caisse en ligne.');
                    if (S.meta.unsupported && S.meta.unsupported.length) warn.push('Non gérés hors ligne (' + S.meta.unsupported.map(esc).join(', ') + ') : les prix peuvent différer de la caisse en ligne.');
                    if (warn.length) setBanner('meta', 'warn', warn.join('<br>'));
                    $('#discount-type').value = S.cart.discount_type;
                    $('#discount-amount').value = S.cart.discount_raw;
                    $('#tendered').value = S.cart.tendered_raw;
                    $('#note').value = S.cart.note;
                    $('#app').hidden = false;       // shown only once the data is loaded: no clicking on an empty till
                    wire();
                    render();
                    renderResults();
                    $('#search').focus();
                    store.purgeOldDrafts();
                    sync.start();
                    return checkConnectivity();
                })
                .then(function () {
                    refreshSnapshot(false);
                    setInterval(function () { checkConnectivity().then(function () { refreshSnapshot(false); }); }, 20000);
                });
        });
    }

    // exposed for the browser tests only (read-only view of the state)
    OPOS.app = { state: S, flushDraft: flushDraft, checkConnectivity: checkConnectivity };

    init().catch(function (err) {
        if (self.console) console.error(err);
        setBanner('fatal', 'bad', 'Erreur au démarrage du mode hors ligne : ' + esc(err && err.message ? err.message : err));
    });
})();
