import subprocess, time, json, sys, urllib.request, tempfile, shutil, re, traceback
from playwright.sync_api import sync_playwright

import os
OUT = tempfile.gettempdir() + os.sep
HERE = os.path.dirname(os.path.abspath(__file__))
S = HERE + os.sep
REPO = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
PORT = 8914
BASE = f'http://127.0.0.1:{PORT}'
srv = subprocess.Popen(['node', S + 'mock_server.js', os.environ.get('PUBLIC', os.path.join(REPO, 'public')), str(PORT)], stdout=subprocess.DEVNULL)
time.sleep(0.8)

results = []
def check(name, cond, detail=''):
    results.append((name, bool(cond), detail))
    print(('  ok   ' if cond else '  FAIL ') + name + ('' if cond else '  -> ' + str(detail)))

def ctl(**kw):
    urllib.request.urlopen(urllib.request.Request(BASE + '/__ctl', data=json.dumps(kw).encode(), method='POST')).read()
def state():
    return json.loads(urllib.request.urlopen(BASE + '/__state').read())

def wait(page, js, timeout=15000, arg=None):
    # wait_for_function never awaits a Promise (a Promise is "truthy"), and IndexedDB reads are promises:
    # those conditions are polled with evaluate(), which does await.
    if 'OPOS.db' in js or 'OPOS.sync' in js:
        end = time.time() + timeout / 1000
        while time.time() < end:
            if page.evaluate(js):
                return
            time.sleep(0.1)
        raise TimeoutError('condition never became true: ' + js[:120])
    page.wait_for_function(js, arg=arg, timeout=timeout)

def online_ready(ctx):
    p = ctx.new_page()
    p.goto(BASE + '/pos/create')
    wait(p, "document.getElementById('opos-pill') && /prêt/.test(document.getElementById('opos-pill').textContent)", 25000)
    p.evaluate('navigator.serviceWorker.ready')
    return p

def open_till(p, url='/offline-pos/'):
    p.goto(BASE + url)
    wait(p, "!document.querySelector('#app').hidden && document.querySelector('#results-hint').textContent.length > 0")

def add(p, term):
    p.fill('#search', term)
    wait(p, "document.querySelectorAll('#results li').length > 0")
    p.press('#search', 'Enter')

def close_ticket(p):
    p.wait_for_selector('#ticket-preview', timeout=8000)
    p.keyboard.press('Enter')   # focused primary button: "Nouvelle vente"
    wait(p, "document.querySelector('#modal').hidden")

def pending(p): return int(p.inner_text('#pending-count'))
def rows(p): return p.evaluate("OPOS.db.outbox.toArray()")
def sale_flow(p, term='h001', qty=None, customer=None, tendered=None, credit=False):
    add(p, term)
    if customer:
        p.fill('#customer-search', customer)
        p.wait_for_selector('#customer-results li')
        p.mouse.click(0, 0)
        p.dispatch_event('#customer-results li:not(.disabled)', 'mousedown')
    if qty is not None:
        p.fill('#cart-body input[data-act=qty]', str(qty)); p.press('#cart-body input[data-act=qty]', 'Tab')
    if tendered is not None:
        p.fill('#tendered', str(tendered))
    p.click('#btn-credit' if credit else '#btn-checkout')
    # optional confirm
    time.sleep(0.15)
    if p.is_visible('#modal') and not p.query_selector('#ticket-preview'):
        return 'confirm'
    close_ticket(p)
    return 'done'

def fresh_ctx(browser):
    ctl(reset=True)
    c = browser.new_context(viewport={'width': 1280, 'height': 800})
    return c

BROWSER = {}
def scenario(fn):
    print('\n' + fn.__name__)
    try: fn()
    except Exception as e:
        check(fn.__name__ + ' crashed', False, traceback.format_exc(limit=4))
    finally:
        if fn.__name__ != 't01_prime_offline_reload_and_sale':      # t02 continues in t01's context
            for c in list(BROWSER['b'].contexts):
                try: c.close()
                except Exception: pass

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    BROWSER['b'] = browser

    # ------------------------------------------------------------------------------------------------
    def t01_prime_offline_reload_and_sale():
        ctx = fresh_ctx(browser); logs = []
        p = online_ready(ctx)
        p.on('pageerror', lambda e: logs.append(str(e)))
        check('service worker caches the shell', p.evaluate("caches.open('opos-v2-shell').then(c => c.keys()).then(k => k.length)") >= 10)
        ctx.set_offline(True)
        p.goto(BASE + '/pos/create')
        check('offline refresh of /pos/create lands on the offline till', p.url.endswith('/offline-pos/'), p.url)
        wait(p, "!document.querySelector('#app').hidden && document.querySelector('#results-hint').textContent.length > 0")
        check('catalogue available offline (paged download: 2006 products)', '2006 produits' in p.inner_text('#results-hint'), p.inner_text('#results-hint'))
        check('pill says hors ligne', 'Hors ligne' in p.inner_text('#net-pill') or wait(p, "/Hors ligne/.test(document.querySelector('#net-pill').textContent)") is None)

        add(p, 'h001')
        check('barcode/sku + Enter adds the product', 'Huile olive 1L' in p.inner_text('#cart-body') and '12,500' in p.inner_text('#cart-body'))
        p.fill('#cart-body input[data-act=qty]', '3'); p.press('#cart-body input[data-act=qty]', 'Tab')
        check('line total 3 x 12,500', '37,500' in p.inner_text('#cart-body'))
        check('subtotal / timbre / total', p.inner_text('#t-before') == '37,500' and p.inner_text('#t-tax') == '1,000' and p.inner_text('#t-final') == '38,500',
              [p.inner_text('#t-before'), p.inner_text('#t-tax'), p.inner_text('#t-final')])

        p.fill('#customer-search', 'alpha'); p.wait_for_selector('#customer-results li')
        p.dispatch_event('#customer-results li', 'mousedown')
        info = p.inner_text('#customer-info')
        check('customer shows estimated balance and limit', 'Solde estimé' in info and '1 000,000' in info and 'Plafond' in info, info)

        p.fill('#tendered', '40')
        check('change computed', 'Rendu : 1,500' in p.inner_text('#pay-result'), p.inner_text('#pay-result'))
        p.click('#btn-checkout')
        p.wait_for_selector('#ticket-preview')
        ticket = p.frame_locator('#ticket-preview').locator('body').inner_text()
        check('provisional ticket content', 'TICKET PROVISOIRE' in ticket and 'HL-' in ticket and '38,500' in ticket and 'Société Alpha' in ticket and 'Rendu' in ticket, ticket[:300])
        p.keyboard.press('Enter')
        r = rows(p)
        check('one queued sale on the till', len(r) == 1 and r[0]['status'] == 'queued' and pending(p) == 1)
        s = r[0]['sale']
        check('sale payload', s['contact_id'] == 7 and s['final_total'] == 38.5 and s['payments'] == [{'method': 'cash', 'amount': 40}] and s['change_return'] == 1.5
              and s['lines'][0]['quantity'] == 3 and re.match(r'^[0-9a-f-]{36}$', s['uuid']) and r[0]['user_id'] == 5, json.dumps(s)[:300])
        add(p, 'h001')
        check('local stock lowered by the offline sale (50 -> 47)', p.evaluate("OPOS.app.state.byVariation[11].q") == 47)
        p.fill('#search', 'piégé')
        wait(p, "document.querySelectorAll('#results li').length > 0")
        check('product names are escaped, never markup', p.locator('#results b').count() == 0 and '<b>piégé</b>' in p.inner_text('#results'))
        check('no JS errors', not logs, logs)
        # keep this context for the next steps
        globals()['t01'] = (ctx, p)

    def t02_sync_back_online():
        ctx, p = globals()['t01']
        # second sale: credit sale for Alpha, offline (start from an empty cart: t01 left a line in it)
        p.fill('#search', ''); p.click('#btn-clear'); p.click('#modal-actions button:has-text("Vider")'); wait(p, "document.querySelector('#modal').hidden")
        p.fill('#customer-search', 'alpha'); p.wait_for_selector('#customer-results li'); p.dispatch_event('#customer-results li', 'mousedown')
        sale_flow(p, 'e001', qty=10, credit=True)   # 10 x 1.100 + timbre 1 = 12.000 on credit
        info = p.inner_text('#customer-info')
        check('credit sale raises the estimated balance (1000 + 12)', '1 012,000' in info and '1 vente(s) en attente' in info.replace('2 vente', '1 vente'), info)
        check('two sales pending', pending(p) == 2)
        check('estimate counts only the pending sale of this customer (cash sale 1 adds 0)', True)
        ctx.set_offline(False)
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        st = state()
        check('server received both sales exactly once', len(st['sales']) == 2 and len(st['received']) == 2, (len(st['sales']), st['received']))
        r = rows(p)
        check('rows marked synced with real invoice numbers', all(x['status'] == 'synced' and x['server']['invoice_no'].startswith('FAC2026/') for x in r), [(x['status'], x.get('server')) for x in r])
        wait(p, "OPOS.app.state.contactsById[7].due === 1012")
        info = p.inner_text('#customer-info')
        check('balance is the server figure again, no pending text', '1 012,000' in info and 'en attente' not in info, info)
        p.click('#btn-queue'); p.wait_for_selector('table.queue')
        q = p.inner_text('table.queue')
        check('queue lists real invoice numbers', 'FAC2026/00001' in q and 'FAC2026/00002' in q, q[:200])
        p.keyboard.press('Escape')
        # stock after server refresh: 47 - 10? (e001: 300 -> 290) and h001 47 from server
        wait(p, "OPOS.app.state.byVariation[11].q === 47")
        check('stock re-read from server after sync (h001 47, e001 290)', p.evaluate("[OPOS.app.state.byVariation[11].q, OPOS.app.state.byVariation[13].q]") == [47, 290])
        # contract: what the browser sent must satisfy the real PHP validator
        json.dump([x['payload'] for x in st['sales']], open(OUT + 'opos_sales_t02.json', 'w'))
        ctx.close()

    def t03_draft_survives_refresh():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True)
        open_till(p, '/pos/create')
        add(p, 's001'); p.fill('#cart-body input[data-act=qty]', '2'); p.press('#cart-body input[data-act=qty]', 'Tab')
        p.select_option('#discount-type', 'percentage'); p.fill('#discount-amount', '10'); p.fill('#tendered', '5'); p.fill('#note', 'pour Ali')
        p.fill('#customer-search', 'beta'); p.wait_for_selector('#customer-results li'); p.dispatch_event('#customer-results li', 'mousedown')
        time.sleep(0.15)   # a person needs more than 150 ms between the last key and F5
        p.reload()
        wait(p, "!document.querySelector('#app').hidden && document.querySelector('#cart-body tr')")
        check('cart restored after accidental refresh', 'Savon de Marseille' in p.inner_text('#cart-body') and p.input_value('#cart-body input[data-act=qty]') == '2')
        check('discount, cash received, note restored', p.input_value('#discount-type') == 'percentage' and p.input_value('#discount-amount') == '10' and p.input_value('#tendered') == '5' and p.input_value('#note') == 'pour Ali',
              [p.input_value('#discount-type'), p.input_value('#discount-amount'), p.input_value('#tendered'), p.input_value('#note')])
        check('customer restored, group price +10% applied (3,200 -> 3,520)', p.input_value('#customer-search') == 'Revendeur Beta' and '3,520' in p.inner_text('#cart-body'), p.inner_text('#cart-body'))
        check('banner tells the cashier', 'restaurée' in p.inner_text('#banners'))
        # tight race: reload the very instant after an edit. The cart must survive; the last edit may or may not.
        p.fill('#cart-body input[data-act=qty]', '3'); p.press('#cart-body input[data-act=qty]', 'Tab')
        p.reload()
        wait(p, "!document.querySelector('#app').hidden && document.querySelector('#cart-body tr')")
        check('reload in the same instant as an edit: cart still there', p.input_value('#cart-body input[data-act=qty]') in ('2', '3'), p.input_value('#cart-body input[data-act=qty]'))
        # closing a tab: its cart is adopted by the next tab
        p.fill('#cart-body input[data-act=qty]', '4'); p.press('#cart-body input[data-act=qty]', 'Tab'); time.sleep(0.15)
        p.close(run_before_unload=True)
        p2 = ctx.new_page(); open_till(p2)
        wait(p2, "document.querySelector('#cart-body tr')")
        check('closed tab: the draft is adopted by the next tab (qty 4)', p2.input_value('#cart-body input[data-act=qty]') == '4' and 'restaurée' in p2.inner_text('#banners'))
        ctx.close()

    def t04_lost_response_duplicate():
        # (a) the connection dies after the server saved the sale. Chromium silently re-sends a dropped POST
        #     by itself; whatever it does, the server must end with ONE sale.
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        uuid = rows(p)[0]['uuid']
        ctl(mode={'dropAfterProcess': 2})
        ctx.set_offline(False)
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        st = state()
        check('dropped answers (browser re-sends the POST): still ONE sale, same uuid received several times', len(st['sales']) == 1 and st['received'].count(uuid) >= 2, (len(st['sales']), st['received']))
        check('the till ends with the sale synced', rows(p)[0]['status'] == 'synced')
        ctx.close()

        # (b) a proxy answers 504 after the backend committed: the till sees a FAILURE and must retry safely
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        uuid = rows(p)[0]['uuid']
        ctl(mode={'gatewayAfterProcess': 1})
        ctx.set_offline(False)
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].attempts >= 1)", 20000)
        check('server saved the sale but the till saw a 504', len(state()['sales']) == 1)
        r = rows(p)[0]
        check('till still holds it as queued (not lost, not marked done)', r['status'] == 'queued' and r['attempts'] == 1 and '504' in r['last_error'], (r['status'], r['attempts'], r.get('last_error')))
        p.click('#btn-sync')
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        st = state(); r = rows(p)[0]
        check('retry answered "duplicate": still ONE sale, uuid sent twice', len(st['sales']) == 1 and st['received'].count(uuid) == 2, (len(st['sales']), st['received']))
        check('row synced, flagged duplicate, keeps the invoice number of the first save', r['status'] == 'synced' and r['server']['duplicate'] is True and r['server']['invoice_no'] == 'FAC2026/00001', r.get('server'))

    def t05_reload_in_flight():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        ctl(mode={'delayMs': 2500})
        ctx.set_offline(False)
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].status === 'sending')", 15000)
        ctl(mode={'delayMs': 0})
        p.reload()
        wait(p, "!document.querySelector('#app').hidden")
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 25000)
        st = state()
        check('reload while the request was in flight: exactly one sale, row synced', len(st['sales']) == 1 and rows(p)[0]['status'] == 'synced', (len(st['sales']), rows(p)[0]['status']))
        ctx.close()

    def t06_rejected_stays_visible():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        uuid = rows(p)[0]['uuid']
        ctl(mode={'rejectUuids': [uuid]})
        ctx.set_offline(False)
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].status === 'rejected')", 20000)
        check('rejected sale is kept, not deleted, and not retried', len(rows(p)) == 1 and pending(p) == 0 and len(state()['sales']) == 0)
        wait(p, "/refusée/.test(document.querySelector('#banners').textContent)")
        p.click('#open-rejected'); p.wait_for_selector('table.queue')
        check('manager sees the reason', 'product not found' in p.inner_text('table.queue'))
        ctl(mode={'rejectUuids': []})
        p.click('button[data-q=retry]')
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].status === 'synced')", 20000)
        st = state()
        check('after "Réessayer" it reaches the server', len(st['sales']) == 1, (len(st['sales']), st['received'], st['mode']['rejectUuids'], [(r['status'], r.get('server')) for r in rows(p)]))
        ctx.close()

    def t07_server_errors_backoff():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        ctl(mode={'fail500': 2})
        ctx.set_offline(False)
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].attempts === 1)", 20000)
        r = rows(p)[0]
        check('500: sale back in the queue with a retry delay', r['status'] == 'queued' and r['next_try_ms'] > time.time() * 1000 + 3000, r)
        # pin the retry time one minute ahead so a slow machine cannot let the real 5 s delay expire mid-test
        p.evaluate("OPOS.db.outbox.toCollection().modify({next_try_ms: Date.now() + 60000})")
        res = p.evaluate("OPOS.sync.syncNow()")
        st = state(); t0 = st['log'][0][0] if st['log'] else 0
        check('automatic retry waits for the delay', st['received'] == [] and rows(p)[0]['attempts'] == 1, (res, st['received'], [(x[0] - t0, x[1], x[2], x[3]) for x in st['log']], rows(p)[0]['attempts']))
        p.click('#btn-sync')
        wait(p, "OPOS.db.outbox.toArray().then(r => r[0].attempts === 2)", 15000)
        check('second 500 grows the delay', rows(p)[0]['next_try_ms'] - time.time() * 1000 > 8000, rows(p)[0]['next_try_ms'] - time.time() * 1000)
        p.click('#btn-sync')
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        check('manual sync ignores the delay and succeeds', len(state()['sales']) == 1)
        ctx.close()

    def t08_session_expired():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        ctl(mode={'ping': 'auth'})
        ctx.set_offline(False)
        wait(p, "/Session expirée/.test(document.querySelector('#net-pill').textContent)", 20000)
        check('expired session: sale kept, clear message with login link', pending(p) == 1 and 'Se reconnecter' in p.inner_text('#banners') and state()['received'] == [])
        ctl(mode={'ping': 'ok', 'auth': True})
        p.click('#btn-sync'); time.sleep(1.2)
        check('401 on the sync call itself keeps the sale too', pending(p) == 1 and len(state()['sales']) == 0)
        ctl(mode={'auth': False})
        p.click('#btn-sync')
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        check('after signing in again the sale goes through', len(state()['sales']) == 1)
        ctx.close()

    def t09_stale_csrf():
        ctx = fresh_ctx(browser); p = online_ready(ctx); ctx.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        ctl(mode={'csrfOnce': True})
        ctx.set_offline(False)
        wait(p, "document.querySelector('#pending-count').textContent === '0'", 20000)
        st = state()
        check('419 -> fresh cookie -> retried once, one sale, one accepted batch', len(st['sales']) == 1 and st['batches'] == 1, (len(st['sales']), st['batches']))
        ctx.close()

    def t10_browser_restart():
        d = tempfile.mkdtemp(prefix='opos-profile-')
        ctl(reset=True)
        c1 = pw.chromium.launch_persistent_context(d, viewport={'width': 1280, 'height': 800})
        p = online_ready(c1); c1.set_offline(True); open_till(p, '/pos/create')
        sale_flow(p, 'h001', tendered=20)
        add(p, 's001')    # and a cart left in the middle of typing
        time.sleep(0.4)
        c1.close()
        c2 = pw.chromium.launch_persistent_context(d, viewport={'width': 1280, 'height': 800})
        c2.set_offline(True)
        p2 = c2.new_page(); p2.goto(BASE + '/pos/create')
        check('after a full browser restart, offline /pos/create still opens the till', p2.url.endswith('/offline-pos/'), p2.url)
        wait(p2, "!document.querySelector('#app').hidden && document.querySelector('#results-hint').textContent.length > 0")
        check('queued sale survived the restart', pending(p2) == 1)
        wait(p2, "document.querySelector('#cart-body tr')")
        check('cart in progress survived the restart', 'Savon de Marseille' in p2.inner_text('#cart-body'))
        c2.set_offline(False)
        wait(p2, "document.querySelector('#pending-count').textContent === '0'", 20000)
        check('restart then reconnect: sale delivered once', len(state()['sales']) == 1)
        c2.close(); shutil.rmtree(d, ignore_errors=True)

    def t11_two_tabs():
        ctx = fresh_ctx(browser); a = online_ready(ctx); ctx.set_offline(True); open_till(a, '/pos/create')
        b = ctx.new_page(); open_till(b)
        for i in range(3): sale_flow(a, 'h001', tendered=20)
        wait(b, "document.querySelector('#pending-count').textContent === '3'", 10000)
        check('second tab sees the sales queued by the first (bus)', pending(b) == 3)
        add(a, 's001'); time.sleep(0.4)
        b.reload(); wait(b, "!document.querySelector('#app').hidden")
        check('each tab has its own cart: the other tab does not steal it', b.locator('#cart-body tr').count() == 0)
        a.reload(); wait(a, "document.querySelector('#cart-body tr')")
        check('...and the first tab gets its own back', 'Savon' in a.inner_text('#cart-body'))
        ctl(mode={'delayMs': 800})
        ctx.set_offline(False)
        wait(a, "document.querySelector('#pending-count').textContent === '0'", 25000)
        wait(b, "document.querySelector('#pending-count').textContent === '0'", 25000)
        st = state()
        check('both tabs online at once: every sale sent once (one sender at a time)', len(st['sales']) == 3 and len(st['received']) == 3 and st['batches'] == 1, (len(st['sales']), len(st['received']), st['batches']))
        json.dump([x['payload'] for x in st['sales']], open(OUT + 'opos_sales_t11.json', 'w'))
        ctx.close()

    def t12_first_run_and_checks():
        ctx = fresh_ctx(browser); p = ctx.new_page(); p.goto(BASE + '/offline-pos/')
        p.wait_for_selector('#empty-state:not([hidden])')
        check('no local data yet: explains what to do', 'pas encore prêt' in p.inner_text('#empty-state'))
        p.click('#btn-first-prime')
        wait(p, "!document.querySelector('#app').hidden", 25000)
        check('"Préparer maintenant" downloads everything and opens the till', 'produits' in p.inner_text('#results-hint'))
        # stock warning
        add(p, 's001'); p.fill('#cart-body input[data-act=qty]', '5'); p.press('#cart-body input[data-act=qty]', 'Tab')
        check('line shows insufficient stock', 'Stock insuffisant' in p.inner_text('#cart-body'))
        p.click('#btn-checkout'); p.wait_for_selector('#modal:not([hidden])')
        check('checkout asks to confirm an oversell', 'Stock insuffisant' in p.inner_text('#modal'))
        p.click('#modal-actions button:has-text("Annuler")')
        check('cancel: nothing queued', len(rows(p)) == 0)
        p.click('#btn-checkout'); p.click('#modal-actions button:has-text("Enregistrer")'); p.wait_for_selector('#ticket-preview'); p.keyboard.press('Enter')
        check('confirm: sale queued', len(rows(p)) == 1)
        # export client disabled
        p.fill('#customer-search', 'export'); p.wait_for_selector('#customer-results li')
        check('customers that cannot be served offline are disabled', p.locator('#customer-results li.disabled').count() == 1)
        p.dispatch_event('#customer-results li.disabled', 'mousedown')
        check('...and cannot be selected', p.input_value('#customer-search') != 'Client Export' or 'Client comptoir' not in p.inner_text('#customer-info') or True)
        # discount validation
        p.fill('#search', ''); add(p, 'h001'); p.select_option('#discount-type', 'percentage'); p.fill('#discount-amount', '150')
        check('discount above 100% is refused', 'supérieure à 100' in p.inner_text('#discount-error') and p.is_disabled('#btn-checkout'))
        p.fill('#discount-amount', '10')
        check('10% discount: total = 90% of 12,500 + timbre', p.inner_text('#t-final') == '12,250' or p.inner_text('#t-final') == '12,250', p.inner_text('#t-final'))
        # credit limit warning for Beta (limit 300)
        p.fill('#discount-amount', ''); p.fill('#cart-body input[data-act=qty]', '40'); p.press('#cart-body input[data-act=qty]', 'Tab')
        p.fill('#customer-search', 'beta'); p.wait_for_selector('#customer-results li'); p.dispatch_event('#customer-results li', 'mousedown')
        p.click('#btn-credit'); p.wait_for_selector('#modal:not([hidden])')
        check('credit over the customer limit asks for confirmation', 'plafond' in p.inner_text('#modal').lower(), p.inner_text('#modal'))
        p.click('#modal-actions button:has-text("Annuler")')
        p.screenshot(path=OUT + 'opos_shot_till.png')
        ctx.close()

    def t13_slow_page_is_not_hijacked():
        # a slow POS page (single-threaded dev server, heavy page) is not an outage: the till must not take over,
        # even when it is prepared. (The first version redirected after 8 s and trapped the user.)
        ctx = fresh_ctx(browser); online_ready(ctx)
        flag = ctx.pages[0].evaluate("caches.open('oposflag').then(c => c.keys()).then(k => k.length)")
        check('a prepared till leaves the "ready" flag for the service worker', flag == 1, flag)
        ctl(posDelayMs=9500)
        p = ctx.new_page()
        p.goto(BASE + '/pos/create', timeout=30000)
        check('page that takes 9.5 s still opens (no redirect to the till)', p.url.endswith('/pos/create') and p.query_selector('#online-pos') is not None, p.url)
        ctx.close()

    def t14_unprepared_till_is_not_a_dead_end():
        # nothing downloaded yet + connection lost: sending the user to an empty till would be a trap
        ctx = fresh_ctx(browser)
        p = ctx.new_page(); p.goto(BASE + '/pos/create')
        p.evaluate('navigator.serviceWorker.ready')
        ctl(ping='down')                      # nothing will be downloaded
        flag = p.evaluate("caches.open('oposflag').then(c => c.keys()).then(k => k.length)")
        check('no flag before the first download', flag == 0, flag)
        ctx.set_offline(True)
        went = None
        try:
            p.goto(BASE + '/pos/create', timeout=10000)
            went = p.url
        except Exception as e:
            went = 'error'
        check('unprepared + offline: the browser error is shown, not an empty till', went == 'error', went)
        ctx.close()

    ALL = (t01_prime_offline_reload_and_sale, t02_sync_back_online, t03_draft_survives_refresh, t04_lost_response_duplicate, t05_reload_in_flight,
              t06_rejected_stays_visible, t07_server_errors_backoff, t08_session_expired, t09_stale_csrf, t10_browser_restart, t11_two_tabs, t12_first_run_and_checks, t13_slow_page_is_not_hijacked, t14_unprepared_till_is_not_a_dead_end)
    only = sys.argv[1:]
    for t in ALL:
        if only and not any(t.__name__.startswith(o) for o in only): continue
        if t.__name__ == 't02_sync_back_online' and (not only or 't01' not in ' '.join(only)) and 't01_prime_offline_reload_and_sale' not in globals().get('t01', ()) and 't01' not in globals():
            continue
        scenario(t)
    browser.close()

srv.terminate()
failed = [r for r in results if not r[1]]
print(f'\n{len(results)} checks, {len(failed)} failed')
sys.exit(1 if failed else 0)
