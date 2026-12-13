<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

/**
 * php artisan telegram:webhook set     register the webhook (run once after deploying / changing the secret)
 * php artisan telegram:webhook info    show what Telegram has registered
 * php artisan telegram:webhook delete  remove the webhook
 */
class TelegramWebhook extends Command
{
    protected $signature = 'telegram:webhook {action=set : set | info | delete}';

    protected $description = 'Register, inspect or remove the Telegram bot webhook';

    public function handle(TelegramClient $client)
    {
        if (! $client->isConfigured()) {
            $this->error('TELEGRAM_BOT_TOKEN is not set in .env');

            return 1;
        }

        switch ($this->argument('action')) {
            case 'set':
                return $this->setWebhook($client);
            case 'info':
                return $this->show($client->call('getWebhookInfo'));
            case 'delete':
                return $this->show($client->call('deleteWebhook', ['drop_pending_updates' => false]));
            default:
                $this->error('Unknown action. Use set, info or delete.');

                return 1;
        }
    }

    protected function setWebhook(TelegramClient $client)
    {
        $secret = (string) config('services.telegram.webhook_secret');

        if (! preg_match('/^[A-Za-z0-9_-]{16,256}$/', $secret)) {
            $this->error('TELEGRAM_WEBHOOK_SECRET must be 16-256 characters: letters, digits, _ and - only.');
            $this->line('Example: php -r "echo bin2hex(random_bytes(24));"');

            return 1;
        }

        $url = rtrim(config('app.url'), '/').'/telegram/webhook/'.$secret;

        if (strpos($url, 'https://') !== 0) {
            $this->error('Telegram only accepts HTTPS webhooks. APP_URL must start with https://');

            return 1;
        }

        $result = $client->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'my_chat_member'],
            'drop_pending_updates' => true,
        ]);

        return $this->show($result);
    }

    protected function show(array $result)
    {
        if ($result['ok']) {
            $this->info('OK');
            if (! empty($result['result']) && is_array($result['result'])) {
                $info = $result['result'];
                // Never print the secret that is part of the URL.
                if (! empty($info['url'])) {
                    $info['url'] = preg_replace('#/telegram/webhook/.+$#', '/telegram/webhook/***', $info['url']);
                }
                $this->line(json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }

            return 0;
        }

        $this->error('Telegram refused the request: '.($result['description'] ?? 'status '.$result['status']));

        return 1;
    }
}
