/*
 * Offline POS - service worker.
 *
 * Lives at the site root on purpose: a service worker can only control pages under its own folder, and the
 * POS screen is /pos/create, not /offline-pos/. Nothing here knows the site's path: everything is resolved
 * from the worker's own URL, so it works on https://shop.example/ and on http://localhost/folder/public/.
 *
 * What it does
 *  1. Precaches the offline sale screen (public/offline-pos/*) so it opens with no network.
 *  2. Keeps those files fresh: network first (3 s), cache when the network is down or slow.
 *  3. When a page navigation fails (network down, or the POS page takes more than 8 s), answers with a
 *     redirect to the offline screen. This is what makes an accidental refresh at the worst moment land
 *     on a working till instead of the browser's "no internet" page.
 *
 * It never caches the application's own pages or API answers (they are private and per user).
 * Bump VERSION when this file's logic changes; the shell files themselves update through step 2.
 */
'use strict';

var VERSION = 'opos-v1';
var CACHE = VERSION + '-shell';
var BASE = new URL('./', self.location.href).pathname;            // '/' or '/folder/public/'
var SHELL = BASE + 'offline-pos/';
var SHELL_FILES = [
    SHELL,
    SHELL + 'index.html',
    SHELL + 'css/app.css',
    SHELL + 'js/dexie.min.js',
    SHELL + 'js/calc.js',
    SHELL + 'js/db.js',
    SHELL + 'js/net.js',
    SHELL + 'js/snapshot.js',
    SHELL + 'js/sync.js',
    SHELL + 'js/receipt.js',
    SHELL + 'js/app.js'
];
var POS_PAGE = /\/pos\/create\/?$/;
var POS_TIMEOUT_MS = 8000;
var SHELL_TIMEOUT_MS = 3000;

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE).then(function (cache) {
            // one by one: a missing optional file must not abort the whole install
            return Promise.all(SHELL_FILES.map(function (url) {
                return fetch(url, { cache: 'reload', credentials: 'same-origin' }).then(function (res) {
                    if (res.ok) return cache.put(url, res);
                }).catch(function () {});
            }));
        }).then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.filter(function (k) { return k.indexOf('opos-') === 0 && k !== CACHE; })
                .map(function (k) { return caches.delete(k); }));
        }).then(function () { return self.clients.claim(); })
    );
});

function timeout(promise, ms) {
    return new Promise(function (resolve, reject) {
        var t = setTimeout(function () { reject(new Error('timeout')); }, ms);
        promise.then(function (v) { clearTimeout(t); resolve(v); }, function (e) { clearTimeout(t); reject(e); });
    });
}

function shellFromCache(request) {
    return caches.open(CACHE).then(function (cache) {
        return cache.match(request, { ignoreSearch: true }).then(function (hit) {
            if (hit) return hit;
            // "/offline-pos/" and "/offline-pos/index.html" are the same page
            if (new URL(request.url).pathname === SHELL) return cache.match(SHELL + 'index.html');
        });
    });
}

function shellNetworkFirst(request) {
    return timeout(fetch(request), SHELL_TIMEOUT_MS).then(function (res) {
        if (res && res.ok) {
            var copy = res.clone();
            caches.open(CACHE).then(function (cache) { cache.put(request, copy); });
        }
        return res;
    }).catch(function () {
        return shellFromCache(request).then(function (hit) { return hit || fetch(request); });
    });
}

function toOfflineScreen() {
    return Response.redirect(SHELL, 302);
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') return;
    var url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // the offline screen's own files (never the API under offline-pos/api/)
    if (url.pathname.indexOf(SHELL) === 0 && url.pathname.indexOf(SHELL + 'api/') !== 0) {
        event.respondWith(shellNetworkFirst(request));
        return;
    }

    if (request.mode !== 'navigate') return;

    // The sale screen itself: if it does not load fast, open the offline till.
    if (POS_PAGE.test(url.pathname)) {
        event.respondWith(timeout(fetch(request), POS_TIMEOUT_MS).catch(toOfflineScreen));
        return;
    }

    // Any other page of the app while the network is down: the offline till is the only thing that can work.
    if (url.pathname.indexOf(BASE) === 0) {
        event.respondWith(fetch(request).catch(toOfflineScreen));
    }
});
