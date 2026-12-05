/*
 * Offline POS - what runs on the normal (online) POS screen.
 *
 *  1. registers the service worker, so the offline till can open with no network;
 *  2. asks the browser not to evict our data (storage.persist);
 *  3. keeps the local copy of products, customers and stock fresh ("preparing" the till in advance);
 *  4. sends sales still waiting in the outbox as soon as the user is on this screen;
 *  5. shows a small status pill, and a red bar with a button to the offline till when the connection drops.
 *
 * It never changes how the online POS works: it only adds a pill to the page.
 */
(function (root) {
    'use strict';

    var OPOS = root.OPOS;
    if (!OPOS || !OPOS.snapshot || !('indexedDB' in root)) return;

    var net = OPOS.net, snap = OPOS.snapshot, store = OPOS.store, db = OPOS.db;
    var scriptSrc = document.currentScript && document.currentScript.src;
    var SHELL_URL = scriptSrc ? new URL('../', scriptSrc).href : '/offlinepos/';
    var SW_URL = scriptSrc ? new URL('../../offlineposworker.js', scriptSrc).href : '/offlineposworker.js';

    var pill, bar, state = { net: 'wait', prime: null, pending: 0, readyAt: 0 };
    // The catalogue download must not compete with the POS page itself (a single-threaded dev server, a slow
    // line): it starts a few seconds after the page has finished loading.
    var primeAllowed = false;

    function el(tag, css, text) {
        var e = document.createElement(tag);
        e.style.cssText = css;
        if (text) e.textContent = text;
        return e;
    }

    function build() {
        pill = el('a', 'position:fixed;left:12px;bottom:12px;z-index:99998;padding:6px 12px;border-radius:14px;font:600 12px/1.2 -apple-system,"Segoe UI",Arial,sans-serif;text-decoration:none;box-shadow:0 2px 8px rgba(0,0,0,.2);cursor:pointer');
        pill.href = SHELL_URL;
        pill.id = 'opos-pill';
        document.body.appendChild(pill);

        bar = el('div', 'position:fixed;left:0;right:0;top:0;z-index:99999;background:#c62828;color:#fff;padding:8px 16px;font:600 14px/1.3 -apple-system,"Segoe UI",Arial,sans-serif;text-align:center;display:none');
        bar.id = 'opos-bar';
        bar.innerHTML = 'Connexion perdue. <a href="' + SHELL_URL + '" style="color:#fff;text-decoration:underline">Ouvrir la caisse hors ligne</a> pour continuer à vendre.';
        document.body.appendChild(bar);
    }

    function paint() {
        var bg = '#e9ecef', fg = '#495057', text = 'Hors ligne : vérification…';
        if (state.prime) {
            bg = '#e8f0fd'; fg = '#153b78'; text = 'Préparation du mode hors ligne… ' + state.prime;
        } else if (state.net === 'offline') {
            bg = '#fde8e8'; fg = '#8a1c1c'; text = 'Hors connexion';
        } else if (state.readyAt) {
            bg = '#e3f4ea'; fg = '#1e6b3c'; text = 'Mode hors ligne prêt';
        }
        if (state.pending > 0) { bg = '#fff1d6'; fg = '#7a4a00'; text += ' · ' + state.pending + ' vente(s) à envoyer'; }
        pill.style.background = bg;
        pill.style.color = fg;
        pill.textContent = text;
        pill.title = 'Ouvrir la caisse hors ligne';
        bar.style.display = state.net === 'offline' ? 'block' : 'none';
    }

    function locationId() {
        var v = document.getElementById('location_id');
        var id = v ? parseInt(v.value, 10) : NaN;
        return id > 0 ? id : null;
    }

    function refreshCounts() {
        return Promise.all([store.outboxCounts(), store.kvGet('primed', {})]).then(function (r) {
            state.pending = r[0].pending;
            var loc = locationId();
            state.readyAt = loc && r[1][loc] ? r[1][loc].at : 0;
            if (state.readyAt) net.markReady();
            paint();
        });
    }

    function check() {
        return net.ping().then(function () { state.net = 'online'; }, function (e) { state.net = e.kind === 'auth' ? 'auth' : 'offline'; })
            .then(function () {
                paint();
                if (state.net !== 'online') return;
                OPOS.sync.requestSync();
                return maybePrime();
            });
    }

    var priming = false;
    function maybePrime() {
        var loc = locationId();
        if (!loc || priming || !primeAllowed) return Promise.resolve();
        return snap.needsPrime(loc).then(function (stale) {
            if (!stale) return;
            return store.pendingSales().then(function (pending) {
                if (pending.length) return;     // never overwrite local figures while sales wait to leave
                priming = true;
                state.prime = '0';
                paint();
                var run = function () {
                    return snap.prime({
                        locationId: loc,
                        onProgress: function (p) { state.prime = (p.stage === 'products' ? 'produits ' : p.stage === 'contacts' ? 'clients ' : '') + (p.done || ''); paint(); }
                    });
                };
                // two tabs on the POS screen must not download the catalogue twice
                var job = navigator.locks ? navigator.locks.request('opos-prime', { ifAvailable: true }, function (lock) { return lock ? run() : null; }) : run();
                return job.catch(function () { /* offline again, or not allowed: try later */ }).then(function () {
                    priming = false;
                    state.prime = null;
                    return refreshCounts();
                });
            });
        });
    }

    function start() {
        build();
        paint();

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(SW_URL).catch(function (e) { if (root.console) console.warn('Offline POS: service worker not registered', e); });
        }
        if (navigator.storage && navigator.storage.persist) navigator.storage.persist().catch(function () {});

        root.addEventListener('online', check);
        root.addEventListener('offline', function () { state.net = 'offline'; paint(); });
        OPOS.bus.on('outbox:changed', refreshCounts);
        OPOS.bus.on('sync:state', function (s) { if (s.status === 'auth') { state.net = 'auth'; paint(); } });

        OPOS.sync.start();
        refreshCounts().then(check);
        var allowPrime = function () { setTimeout(function () { primeAllowed = true; check(); }, 5000); };
        if (document.readyState === 'complete') allowPrime(); else root.addEventListener('load', allowPrime);
        setInterval(function () { check().then(refreshCounts); }, 30000);
        store.purgeSynced();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})(self);
