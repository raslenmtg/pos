/*
 * Offline POS - sync engine: sends the outbox to the server, one batch at a time.
 *
 * Guarantees
 *  - A sale leaves the outbox only when the server answers created/duplicate/rejected for its UUID.
 *  - Sending twice is harmless: the server keeps one sale per UUID ("duplicate" = already there).
 *  - Only one tab sends at a time (Web Locks); the others just refresh their screen from the bus.
 *  - A reload in the middle of a request leaves rows "sending": they go back to "queued" on the next run.
 *  - Failures back off 5s, 15s, 1min, 5min, 15min (manual "Synchroniser" ignores the wait).
 */
(function (root) {
    'use strict';

    var OPOS = root.OPOS, db = OPOS.db, net = OPOS.net, calc = OPOS.calc, bus = OPOS.bus;

    var BATCH = 25;
    var busy = false;          // fallback when Web Locks are missing
    var timer = null;
    var state = { status: 'idle', detail: null };   // idle | syncing | offline | auth | forbidden | server

    function setState(status, detail) {
        state = { status: status, detail: detail || null };
        bus.emit('sync:state', state);
    }

    function withLock(fn) {
        if (root.navigator && navigator.locks) {
            return navigator.locks.request('opos-sync', { ifAvailable: true }, function (lock) {
                return lock ? fn() : { skipped: true };
            });
        }
        if (busy) return Promise.resolve({ skipped: true });
        busy = true;
        return fn().then(function (r) { busy = false; return r; }, function (e) { busy = false; throw e; });
    }

    function postBatch(sales) {
        return net.postJson('sync', { sales: sales }, 60000).catch(function (err) {
            if (err.kind !== 'csrf') throw err;
            // stale XSRF token: any GET hands out a fresh cookie, then one retry
            return net.ping().then(function () { return net.postJson('sync', { sales: sales }, 60000); });
        });
    }

    function giveBack(rows, err) {
        // back to the queue, wait before the next try
        var now = Date.now();
        return db.transaction('rw', db.outbox, function () {
            return Promise.all(rows.map(function (r) {
                return db.outbox.get(r.uuid).then(function (cur) {
                    if (!cur || cur.status !== 'sending') return;
                    var attempts = (cur.attempts || 0) + 1;
                    return db.outbox.update(r.uuid, {
                        status: 'queued',
                        attempts: attempts,
                        next_try_ms: now + calc.backoffSeconds(attempts) * 1000,
                        last_error: err
                    });
                });
            }));
        });
    }

    function applyResults(rows, response) {
        var byUuid = {};
        rows.forEach(function (r) { byUuid[r.uuid] = r; });
        var seen = {};
        var summary = { synced: 0, rejected: 0, retry: 0 };
        var now = Date.now();

        return db.transaction('rw', db.outbox, db.contacts, function () {
            var jobs = [];
            (response.results || []).forEach(function (res) {
                var row = byUuid[res.uuid];
                if (!row) return;
                seen[res.uuid] = true;
                if (res.status === 'created' || res.status === 'duplicate') {
                    summary.synced++;
                    jobs.push(db.outbox.update(row.uuid, {
                        status: 'synced', synced_ms: now, last_error: null,
                        warnings: res.warnings || [],
                        server: { transaction_id: res.transaction_id, invoice_no: res.invoice_no, final_total: res.final_total, duplicate: res.status === 'duplicate' }
                    }));
                } else if (res.status === 'rejected') {
                    summary.rejected++;
                    jobs.push(db.outbox.update(row.uuid, { status: 'rejected', errors: res.errors || [], last_error: (res.errors || []).join(' | ') }));
                } else {
                    summary.retry++;
                    var attempts = (row.attempts || 0) + 1;
                    jobs.push(db.outbox.update(row.uuid, {
                        status: 'queued', attempts: attempts,
                        next_try_ms: now + calc.backoffSeconds(attempts) * 1000,
                        last_error: (res.errors || ['server error']).join(' | ')
                    }));
                }
            });
            // anything the server did not mention goes back to the queue
            rows.forEach(function (r) {
                if (seen[r.uuid]) return;
                summary.retry++;
                var attempts = (r.attempts || 0) + 1;
                jobs.push(db.outbox.update(r.uuid, { status: 'queued', attempts: attempts, next_try_ms: now + calc.backoffSeconds(attempts) * 1000, last_error: 'no answer for this sale' }));
            });
            // real balances for the customers just settled
            Object.keys(response.balances || {}).forEach(function (id) {
                jobs.push(db.contacts.update(parseInt(id, 10), { due: response.balances[id] }));
            });
            return Promise.all(jobs);
        }).then(function () { return summary; });
    }

    function run(force) {
        return net.ping().then(function (who) {
            var total = { synced: 0, rejected: 0, retry: 0 };

            // rows left "sending" by a closed tab: we hold the lock, nobody is sending them
            return db.outbox.where('status').equals('sending').modify({ status: 'queued' }).then(function () {
                function next() {
                    var now = Date.now();
                    return db.outbox.where('status').equals('queued')
                        .filter(function (r) { return r.user_id === who.user_id && (force || !r.next_try_ms || r.next_try_ms <= now); })
                        .sortBy('created_ms')
                        .then(function (all) {
                            var rows = all.slice(0, BATCH);
                            if (rows.length === 0) return total;
                            setState('syncing', { left: all.length });
                            return db.transaction('rw', db.outbox, function () {
                                return Promise.all(rows.map(function (r) { return db.outbox.update(r.uuid, { status: 'sending', sending_ms: Date.now() }); }));
                            }).then(function () {
                                return postBatch(rows.map(function (r) { return r.sale; })).then(function (response) {
                                    return applyResults(rows, response).then(function (s) {
                                        total.synced += s.synced; total.rejected += s.rejected; total.retry += s.retry;
                                        bus.emit('outbox:changed', { balances: response.balances || {} });
                                        // a retry means the server is struggling: stop here, the timer comes back
                                        return s.retry > 0 ? total : next();
                                    });
                                }, function (err) {
                                    return giveBack(rows, err.kind + (err.status ? ' ' + err.status : '')).then(function () { throw err; });
                                });
                            });
                        });
                }
                return next();
            });
        });
    }

    /**
     * @param {{force?: boolean}} opts force = ignore the retry delays (manual button)
     * @returns {Promise<{status: string, synced?: number, rejected?: number, skipped?: boolean}>}
     */
    function syncNow(opts) {
        var force = !!(opts && opts.force);
        return withLock(function () {
            return run(force).then(function (total) {
                setState('idle');
                bus.emit('outbox:changed', {});
                if (total.synced > 0) bus.emit('sync:done', total);
                return db.outbox.where('status').equals('synced').filter(function (r) { return r.created_ms < Date.now() - 7 * 86400000; }).delete().then(function () {
                    return { status: 'idle', synced: total.synced, rejected: total.rejected, retry: total.retry };
                });
            }, function (err) {
                var kind = err && err.kind ? err.kind : 'server';
                setState(kind, err && err.message);
                bus.emit('outbox:changed', {});
                return { status: kind };
            });
        }).then(function (r) { return r && r.skipped ? { status: 'skipped', skipped: true } : r; });
    }

    var pendingRun = null;
    /** Debounced trigger used by events (online, visibility, new sale, timer). */
    function requestSync() {
        if (pendingRun) return;
        pendingRun = setTimeout(function () {
            pendingRun = null;
            syncNow();
        }, 400);
    }

    function start() {
        root.addEventListener('online', requestSync);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) requestSync(); });
        bus.on('outbox:enqueued', requestSync);
        if (timer) clearInterval(timer);
        timer = setInterval(function () {
            db.outbox.where('status').equals('queued').count().then(function (n) { if (n > 0) requestSync(); });
        }, 20000);
        requestSync();
    }

    // ---- manager actions on rejected sales ---------------------------------------------------------
    function retryRejected(uuid) {
        return db.outbox.update(uuid, { status: 'queued', errors: [], last_error: null, attempts: 0, next_try_ms: 0 })
            .then(function () { bus.emit('outbox:changed', {}); requestSync(); });
    }

    function discardRejected(uuid) {
        return db.outbox.get(uuid).then(function (r) {
            if (!r || r.status !== 'rejected') return;
            return db.outbox.delete(uuid).then(function () { bus.emit('outbox:changed', {}); });
        });
    }

    OPOS.sync = { syncNow: syncNow, requestSync: requestSync, start: start, retryRejected: retryRejected, discardRejected: discardRejected, getState: function () { return state; } };
})(self);
