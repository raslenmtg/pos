/*
 * Offline POS - snapshot ("prime"): copies what the till needs to work alone into IndexedDB.
 *
 *   meta      shop, user, locations, timbre, order tax, register state, unsupported features
 *   contacts  customers + server balance
 *   products  catalogue and stock of ONE location
 *
 * Each part is fetched completely into memory first and written in a single IndexedDB transaction, so a
 * connection lost half way leaves the previous (complete) copy untouched.
 */
(function (root) {
    'use strict';

    var OPOS = root.OPOS, db = OPOS.db, store = OPOS.store, net = OPOS.net, calc = OPOS.calc;

    var STALE_AFTER_MS = 4 * 3600 * 1000;

    function fetchAllPages(path, onPage) {
        var items = [];
        function next(after) {
            var url = path + (path.indexOf('?') > -1 ? '&' : '?') + 'after=' + after;
            return net.getJson(url, 60000).then(function (res) {
                items = items.concat(res.items);
                if (onPage) onPage(items.length);
                return res.next_after ? next(res.next_after) : items;
            });
        }
        return next(0);
    }

    /**
     * Sales not yet on the server have already left the shelf: take them off the stock the server just
     * reported, otherwise a refresh would "give back" the stock sold offline.
     */
    function pendingQuantities(locationId) {
        return db.outbox.where('status').anyOf('queued', 'sending').toArray().then(function (rows) {
            var qty = {};
            rows.forEach(function (r) {
                if (r.location_id !== locationId) return;
                r.sale.lines.forEach(function (l) { qty[l.variation_id] = (qty[l.variation_id] || 0) + l.quantity; });
            });
            return qty;
        });
    }

    /**
     * @param {{locationId: number, onProgress?: function}} opts
     * @returns {Promise<{contacts: number, products: number}>}
     */
    function prime(opts) {
        var locationId = opts.locationId;
        var progress = opts.onProgress || function () {};
        progress({ stage: 'meta' });

        return net.getJson('snapshot?part=meta', 60000).then(function (meta) {
            var allowed = meta.locations.some(function (l) { return l.id === locationId; });
            if (!allowed) throw new net.NetError('forbidden', 403, 'location not allowed');

            progress({ stage: 'contacts', done: 0, total: meta.counts.contacts });
            return fetchAllPages('snapshot?part=contacts', function (n) {
                progress({ stage: 'contacts', done: n, total: meta.counts.contacts });
            }).then(function (contacts) {
                progress({ stage: 'products', done: 0 });
                return fetchAllPages('snapshot?part=products&location_id=' + locationId, function (n) {
                    progress({ stage: 'products', done: n });
                }).then(function (products) {
                    // one transaction: the pending quantities are read in the same snapshot of the database
                    // that gets overwritten, so a sale queued while the pages were downloading is not lost
                    return db.transaction('rw', db.kv, db.contacts, db.products, db.outbox, function () {
                        return pendingQuantities(locationId).then(function (pending) {
                            var rows = products.map(function (p) {
                                p.l = locationId;
                                if (p.q !== null && pending[p.v]) p.q = calc.round(p.q - pending[p.v], 4);
                                return p;
                            });
                            return db.contacts.clear()
                                .then(function () { return db.contacts.bulkPut(contacts); })
                                .then(function () { return db.products.where('l').equals(locationId).delete(); })
                                .then(function () { return db.products.bulkPut(rows); })
                                .then(function () { return store.kvGet('primed', {}); })
                                .then(function (primed) {
                                    primed[locationId] = { at: Date.now(), products: rows.length };
                                    return store.kvSet('primed', primed);
                                })
                                .then(function () { return store.kvSet('meta', meta); })
                                .then(function () { return store.kvSet('snapshot_at', Date.now()); })
                                .then(function () { net.markReady(); return { contacts: contacts.length, products: rows.length }; });
                        });
                    });
                });
            });
        });
    }

    /** True when there is no usable copy for this location or it is older than STALE_AFTER_MS. */
    function needsPrime(locationId) {
        return store.kvGet('primed', {}).then(function (primed) {
            var p = primed[locationId];
            return store.kvGet('meta', null).then(function (meta) {
                return !p || !meta || Date.now() - p.at > STALE_AFTER_MS;
            });
        });
    }

    /** Reads the catalogue of a location into memory with the lower-case search keys added. */
    function loadCatalog(locationId) {
        return db.products.where('l').equals(locationId).toArray().then(function (rows) {
            return rows.map(calc.indexProduct);
        });
    }

    OPOS.snapshot = { prime: prime, needsPrime: needsPrime, loadCatalog: loadCatalog, STALE_AFTER_MS: STALE_AFTER_MS };
})(self);
