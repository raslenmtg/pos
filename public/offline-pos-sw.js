/*
 * Clean-up worker. The offline till is NOT connected to the POS screen any more: nothing registers a service
 * worker, so this file only exists to remove one that an earlier version left in a browser. When the browser
 * checks this address it installs this script, which deletes the offline caches and unregisters itself.
 * It never touches IndexedDB (sales waiting to be sent stay in the browser).
 * Old address of the same clean-up: delete this file after a few days.
 */
self.addEventListener("install", function () { self.skipWaiting(); });
self.addEventListener("activate", function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) { return Promise.all(keys.filter(function (k) { return /^opos/.test(k); }).map(function (k) { return caches.delete(k); })); })
            .then(function () { return self.registration.unregister(); })
    );
});
// no fetch handler: every request goes straight to the network
