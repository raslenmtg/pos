# Telegram notifications

A business receives its important alerts on Telegram, without logging in to Simplex Gestion.
Business settings → **Notifications Telegram**: connect Telegram, tick the alerts wanted.

> Status: linted (`php -l`) but **not yet run against a real database**. Test every alert once on a staging business.

## Setup

`.env`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME` (without the @) and, for the owner-only
"new business registered" alert, `TELEGRAM_CHAT_ID`. Then `php artisan config:clear`.

No migration, no webhook, no queue worker.

## Storage

One Telegram chat per business, in the existing `business.common_settings` JSON column:

```json
{ "telegram": { "chat_id": "123", "username": "raslen",
                "events": { "credit_sale": {"enabled": 1}, "large_sale": {"enabled": 1, "threshold": 5000} } } }
```

`BusinessController@postBusinessSettings` keeps this key when the main settings form is saved.

## How linking works (no webhook)

1. **Ouvrir Telegram** (`GET /telegram/go`) redirects to `https://t.me/<bot>?start=<token>`. The token is `business_id` +
   expiry + an HMAC signature made with `APP_KEY` (valid 15 minutes, nothing stored).
2. The user presses **Start**; Telegram queues `/start <token>` for the bot.
3. **Vérifier la connexion** (`GET /telegram/check`) reads the bot's pending messages with the Bot API `getUpdates`, checks the
   signature, stores the `chat_id` and confirms the updates, then returns to the settings page with the result.
4. **Déconnecter** removes the chat. If the user blocks the bot, the chat is removed automatically.

The tab uses no JavaScript: its fields point to a separate `<form id="tg_form">` (`form="tg_form"`), so the main
"Update settings" form is not affected.

`getUpdates` cannot be used while a webhook is set on the bot (Telegram answers 409): delete the webhook once
(`https://api.telegram.org/bot<token>/deleteWebhook`) if one was registered before.

## Alerts

| Key | Alert | Sent when |
|---|---|---|
| `credit_sale` | New credit sale | a final sale is saved with an unpaid balance |
| `payment_received` | Customer payment / ledger discount | payment on an invoice, on the contact screen or POS "pay due", ledger discount on a customer |
| `large_sale` | Large sale | final sale total ≥ the threshold (off until enabled) |
| `sale_changed` | Sale updated / deleted | a final sale is edited or deleted (shows the employee) |
| `customer_return` | Customer return | a sell return is created or updated |
| `low_stock` | Low stock | an operation brings a product down to its alert quantity |
| `out_of_stock` | Out of stock | an operation brings a product to 0 |
| `inventory_adjustment` | Inventory adjustment | an inventory count removes stock (`adjustment_type = inventory`) |
| `stock_transfer` | Stock transfer | a transfer is created |
| `online_order` | Online order | the storefront receives an order |

Stock alerts compare the quantity before the operation (current + removed) with the limit, so a product that was already
low is not announced again. They are not checked when a sale is edited.

## Code map

- `app/Services/Telegram/TelegramNotifier.php` — messages; called **after** `DB::commit()`, never throws. Messages are
  collected and sent after the HTTP response (1 per second per chat, one retry on 429).
- `app/Services/Telegram/TelegramClient.php` — Bot API wrapper; strips the bot token from logged errors.
- `app/Http/Controllers/TelegramSettingsController.php` — link, poll, disconnect, save, test.
- `config/telegram_notifications.php` — catalogue of alerts and defaults.
- Hooks: `SellPosController` (store / update / destroy), `TransactionPaymentController`, `LedgerDiscountController@store`,
  `SellReturnController@store`, `InventaireController`, `StockAdjustmentController@store`, `StockTransferController@store`,
  Ecommerce `OnlineStoreController@placeOrder` and `OnlineOrdersController@finalize`.
