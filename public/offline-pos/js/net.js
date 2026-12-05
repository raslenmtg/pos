/*
 * Offline POS - network helpers and a tiny cross-tab event bus.
 *
 * Every call classifies the failure so the callers never guess from an exception message:
 *   offline    no network, timeout, captive portal or anything not answering with JSON
 *   auth       the session is gone (401 / redirect to login): the user must sign in again
 *   csrf       419, the XSRF token is stale: ping once to get a fresh cookie and retry
 *   forbidden  403, this user may not sell here
 *   invalid    422, the request itself is wrong (retrying will not help)
 *   server     5xx, the server is up but failing: retry later
 */
(function (root) {
    'use strict';

    // The scripts are deferred, so currentScript is set while this runs: it tells where /offline-pos/ lives
    // (site root in production, a sub-folder on a local XAMPP) without hard-coding any path.
    var scriptSrc = document.currentScript && document.currentScript.src;
    // The API prefix must NOT be a folder that exists in public/: PHP's built-in server (php artisan serve)
    // mangles the URL of any route that starts with an existing folder name (Laravel then sees "api/ping").
    // net.js lives in <site>/offline-pos/js/, so ../../ is the site root.
    var API = scriptSrc ? new URL('../../offline-pos-api/', scriptSrc).href : '/offline-pos-api/';

    // Flag the service worker looks for before it sends a failed page to the offline till (see offline-pos-sw.js):
    // the till is only a way out once it holds a copy of the catalogue.
    var READY_URL = scriptSrc ? new URL('../ready', scriptSrc).href : '/offline-pos/ready';
    function markReady() {
        if (!root.caches) return;
        try { root.caches.open('oposflag').then(function (c) { return c.put(READY_URL, new Response('1')); }).catch(function () {}); } catch (e) { /* private mode */ }
    }

    function xsrfToken() {
        var m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
        return m ? decodeURIComponent(m[1]) : '';
    }

    function NetError(kind, status, message) {
        this.kind = kind;
        this.status = status || 0;
        this.message = message || kind;
    }

    function request(method, path, body, timeoutMs) {
        var ctrl = new AbortController();
        var timer = setTimeout(function () { ctrl.abort(); }, timeoutMs || 15000);
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        var init = { method: method, headers: headers, credentials: 'same-origin', cache: 'no-store', redirect: 'manual', signal: ctrl.signal };
        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            headers['X-XSRF-TOKEN'] = xsrfToken();
            init.body = JSON.stringify(body);
        }
        return fetch(API + path, init).then(function (res) {
            clearTimeout(timer);
            if (res.type === 'opaqueredirect' || res.status === 401) throw new NetError('auth', 401);
            if (res.status === 419) throw new NetError('csrf', 419);
            if (res.status === 403) throw new NetError('forbidden', 403);
            if (res.status === 422) return res.json().catch(function () { return {}; }).then(function (j) { throw new NetError('invalid', 422, j.error || 'invalid'); });
            if (res.status >= 500) throw new NetError('server', res.status);
            if (!res.ok) throw new NetError('server', res.status);
            return res.json().catch(function () { throw new NetError('offline', 0, 'not json'); });
        }, function (err) {
            clearTimeout(timer);
            throw new NetError('offline', 0, err && err.message);
        });
    }

    function getJson(path, timeoutMs) { return request('GET', path, undefined, timeoutMs); }
    function postJson(path, body, timeoutMs) { return request('POST', path, body, timeoutMs); }

    /** True only when the server really answered as a logged-in user (navigator.onLine alone lies). */
    function ping() {
        return getJson('ping', 8000).then(function (j) { return j && j.ok ? j : Promise.reject(new NetError('offline', 0)); });
    }

    // ---- bus: same-tab listeners + other tabs through BroadcastChannel -----------------------------
    var channel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('simplex-offline-pos') : null;
    var listeners = {};

    function on(type, fn) {
        (listeners[type] = listeners[type] || []).push(fn);
    }

    function dispatch(type, data) {
        (listeners[type] || []).forEach(function (fn) {
            try { fn(data); } catch (e) { if (root.console) console.error(e); }
        });
    }

    function emit(type, data) {
        dispatch(type, data);
        if (channel) channel.postMessage({ type: type, data: data });
    }

    if (channel) {
        channel.onmessage = function (ev) {
            if (ev.data && ev.data.type) dispatch(ev.data.type, ev.data.data);
        };
    }

    root.OPOS = root.OPOS || {};
    root.OPOS.net = { API: API, NetError: NetError, getJson: getJson, postJson: postJson, ping: ping, xsrfToken: xsrfToken, markReady: markReady };
    root.OPOS.bus = { on: on, emit: emit };
})(self);
