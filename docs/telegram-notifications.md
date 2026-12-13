# Telegram notifications

Business users receive their important alerts on Telegram, without logging in to Simplex Gestion.
Each user links their own Telegram with a one-time link and chooses which alerts they want
(Business settings → **Notifications Telegram**).

> Status: linted (`php -l`) and column names checked against the migrations, but **not yet run against a real database**.
> Test every alert once on a staging business before announcing it to customers.

## Setup (once per server)

1. `.env`
   ```env
   TELEGRAM_BOT_TOKEN=123456:ABC...            # from @BotFather
   TELEGRAM_BOT_USERNAME=SimplexGestionBot     # without the @
   TELEGRAM_WEBHOOK_SECRET=<32+ chars, A-Z a-z 0-9 _ ->   # php -r "echo bin2hex(random_bytes(24));"
   TELEGRAM_CHAT_ID=<your own chat id>         # optional: owner-only alert "new business registered"
   APP_URL=https://simplexgestion.tn           # must be https
   ```
2. `php artisan migrate`
3. `php artisan config:clear` (or `config:cache`)
4. `php artisan telegram:webhook set` — registers the webhook. `telegram:webhook info` / `delete` also exist.
5. Queue (recommended): `QUEUE_CONNECTION=database` and a worker (`php artisan queue:work`, kept alive by supervisor, or
   `queue:work --stop-when-empty` every minute from cron on shared hosting).
   With the default `sync` queue it still works: messages are sent after the HTTP response, so the POS never waits on Telegram.

Once the webhook is set, `getUpdates` no longer works for this bot (Telegram allows one or the other).
Use `@userinfobot` to read a chat id.

## How linking works

1. A user with the *business settings* permission clicks **Connecter Telegram** → a link `t.me/<bot>?start=<token>` is created.
   The token is random, single use, expires after 15 minutes and only its sha256 hash is stored.
2. They open it in Telegram and press **Start** → the webhook receives `/start <token>` and links that chat to that user.
3. The business always comes from the token, never from chat text. Only private chats are accepted (never groups).
4. `/stop` in the bot unlinks. `/status` shows the state. If the user blocks the bot, the link is removed automatically.

There is no screen to manage other users' devices: every user manages only their own link and choices.

## Alerts

| Key | Alert | Sent when |
|---|---|---|
| `credit_sale` | New credit sale | a final sale is saved with an unpaid balance |
| `payment_received` | Customer payment / ledger discount | payment on an invoice, payment on the contact screen or POS "pay due", ledger discount on a customer |
| `large_sale` | Large sale | final sale total ≥ the user's threshold (off until a threshold is set) |
| `sale_changed` | Sale updated / deleted | a final sale is edited or deleted (shows the employee) |
| `customer_return` | Customer return | a sell return is created or updated |
| `low_stock` | Low stock | stock falls to the product's alert quantity |
| `out_of_stock` | Out of stock | stock reaches 0 |
| `inventory_adjustment` | Inventory adjustment | an inventory count removes stock (`adjustment_type = inventory`) |
| `stock_transfer` | Stock transfer | a transfer is created (source, destination, quantities, status) |
| `online_order` | Online order | the storefront receives an order (same data as *Commandes en ligne*) |

Who receives an alert: linked users of the same business who enabled it, who hold one of the permissions listed
in `config/telegram_notifications.php`, and who may access the location. Admin-role users pass every permission check.
Users limited to their own sales only receive alerts about records they created.

Stock alerts fire on a **change of state** only (ok → low, → out), tracked in `telegram_stock_states`, so selling the same
low product ten times sends one message. A big movement (inventory, large sale) is grouped into one message.

## Code map

- `app/Services/Telegram/TelegramNotifier.php` — message building, recipients, stock state. Every public method is called
  **after** `DB::commit()` and never throws.
- `app/Services/Telegram/TelegramClient.php` — Bot API wrapper; strips the bot token from logged errors.
- `app/Services/Telegram/TelegramLinker.php`, `TelegramPreferences.php` — link tokens, per-user choices.
- `app/Jobs/SendTelegramMessage.php` — queued send: blocked users are unlinked, 429 retried, bad HTML resent as plain text.
- `app/Http/Controllers/TelegramWebhookController.php` (public webhook), `TelegramSettingsController.php` (settings tab).
- `config/telegram_notifications.php` — catalogue of alerts, labels, permissions, defaults. Add an alert here first.
- Hooks: `SellPosController` (store / update / destroy), `TransactionPaymentController` (store, postPayContactDue),
  `LedgerDiscountController@store`, `SellReturnController@store`, `InventaireController` (store / update),
  `StockAdjustmentController@store`, `StockTransferController@store`, Ecommerce `OnlineStoreController@placeOrder` and
  `OnlineOrdersController@finalize`.

## Not covered yet

Alerts are not sent for sales created by the API (`placeOrdersApi`), *convert quotation to invoice*, recurring invoices or
imports; for payment-only edits on a POS sale; or when a pending stock transfer is completed later. Stock alerts also do not
run after purchase returns, manufacturing or those same paths. Each of these is a one-line call to `TelegramNotifier`
after its commit.
