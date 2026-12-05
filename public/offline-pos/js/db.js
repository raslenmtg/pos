/*
 * Offline POS - local database (IndexedDB through Dexie).
 *
 *   kv        small key/value records: meta (shop data), primed (per location), till code, sequence...
 *   contacts  customers with the server balance at snapshot time
 *   products  catalogue per location, primary key [l+v] = [location id, variation id]
 *   outbox    every sale made offline, until the server confirms it. NEVER deleted before that.
 *   drafts    the cart being typed, one per browser tab, so an accidental refresh loses nothing
 *
 * Outbox status: queued -> sending -> synced | rejected   (a failed attempt goes back to queued)
 */
(function (root) {
    'use strict';

    var db = new Dexie('simplex-offline-pos');
    db.version(1).stores({
        kv: 'key',
        contacts: 'id',
        products: '[l+v], l',
        outbox: 'uuid, status, created_ms, user_id',
        drafts: 'tab, updated_ms'
    });

    function kvGet(key, fallback) {
        return db.kv.get(key).then(function (row) { return row ? row.value : fallback; });
    }

    function kvSet(key, value) {
        return db.kv.put({ key: key, value: value });
    }

    function randomBytes(n) {
        var a = new Uint8Array(n);
        (root.crypto || root.msCrypto).getRandomValues(a);   // works on plain http too, unlike crypto.randomUUID()
        return a;
    }

    /** Short code identifying this browser/till on printed references (HL-K3F-0007). Stable once created. */
    function tillCode() {
        return kvGet('till_code', null).then(function (code) {
            if (code) return code;
            var alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            var bytes = randomBytes(3), out = '';
            for (var i = 0; i < 3; i++) out += alphabet[bytes[i] % alphabet.length];
            return kvSet('till_code', out).then(function () { return out; });
        });
    }

    /** Next ticket number of this till, increments inside the caller's transaction when given one. */
    function nextSeq() {
        return kvGet('seq', 0).then(function (n) {
            n = n + 1;
            return kvSet('seq', n).then(function () { return n; });
        });
    }

    // ---- drafts -----------------------------------------------------------------------------------
    function saveDraft(tab, cart) {
        return db.drafts.put({ tab: tab, updated_ms: Date.now(), cart: cart });
    }

    function loadDraft(tab) {
        return db.drafts.get(tab);
    }

    function deleteDraft(tab) {
        return db.drafts.delete(tab);
    }

    /**
     * A draft whose tab is gone (browser restarted, tab closed by mistake): the most recent one that no
     * live tab owns. `aliveTabs` = ids of tabs currently holding their Web Lock.
     */
    function findOrphanDraft(aliveTabs) {
        return db.drafts.orderBy('updated_ms').reverse().filter(function (d) {
            return aliveTabs.indexOf(d.tab) === -1 && d.cart && d.cart.lines && d.cart.lines.length > 0;
        }).first();
    }

    /** Drafts untouched for 3 days are dropped; an empty draft is useless anywhere. */
    function purgeOldDrafts() {
        var limit = Date.now() - 3 * 86400000;
        return db.drafts.filter(function (d) {
            return d.updated_ms < limit || !d.cart || !d.cart.lines || d.cart.lines.length === 0;
        }).delete();
    }

    // ---- outbox -----------------------------------------------------------------------------------
    function pendingSales(userId) {
        return db.outbox.where('status').anyOf('queued', 'sending').filter(function (r) {
            return userId === undefined || r.user_id === userId;
        }).toArray();
    }

    function outboxCounts() {
        return Promise.all([
            db.outbox.where('status').anyOf('queued', 'sending').count(),
            db.outbox.where('status').equals('rejected').count()
        ]).then(function (r) { return { pending: r[0], rejected: r[1] }; });
    }

    /** Synced sales are kept 7 days for reprinting with the real invoice number, then forgotten. */
    function purgeSynced() {
        var limit = Date.now() - 7 * 86400000;
        return db.outbox.where('status').equals('synced').filter(function (r) { return r.created_ms < limit; }).delete();
    }

    root.OPOS = root.OPOS || {};
    root.OPOS.db = db;
    root.OPOS.store = {
        kvGet: kvGet, kvSet: kvSet, randomBytes: randomBytes, tillCode: tillCode, nextSeq: nextSeq,
        saveDraft: saveDraft, loadDraft: loadDraft, deleteDraft: deleteDraft, findOrphanDraft: findOrphanDraft,
        purgeOldDrafts: purgeOldDrafts, pendingSales: pendingSales, outboxCounts: outboxCounts, purgeSynced: purgeSynced
    };
})(typeof self !== 'undefined' ? self : this);
