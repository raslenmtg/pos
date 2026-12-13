<?php

namespace App\Jobs;

use App\Jobs\Middleware\ThrottleTelegramChat;
use App\Services\Telegram\TelegramClient;
use App\TelegramLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Sends one Telegram message to one linked chat.
 *
 * - 403 / "chat not found": the user blocked the bot or deleted the chat -> the link is deactivated.
 * - 429: Telegram flood control -> released and retried after the delay Telegram asks for.
 * - HTML parse error: resent once as plain text so the alert is never lost.
 * - Anything else: retried a few times, then dropped with a warning (never breaks a sale).
 */
class SendTelegramMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 0;

    public $maxExceptions = 3;

    public $linkId;

    public $chatId;

    public $text;

    public function __construct(int $linkId, string $chatId, string $text)
    {
        $this->linkId = $linkId;
        $this->chatId = $chatId;
        $this->text = $text;
    }

    public function retryUntil()
    {
        return now()->addMinutes(10);
    }

    public function backoff()
    {
        return [5, 30, 120];
    }

    public function middleware()
    {
        return [new ThrottleTelegramChat($this->chatId)];
    }

    public function handle(TelegramClient $client)
    {
        $result = $client->sendMessage($this->chatId, $this->text);

        if ($result['ok']) {
            return;
        }

        $status = (int) $result['status'];
        $description = (string) ($result['description'] ?? '');

        // The user blocked the bot / chat no longer exists: stop sending to it.
        if ($status === 403 || ($status === 400 && stripos($description, 'chat not found') !== false)) {
            TelegramLink::where('id', $this->linkId)->update(['is_active' => 0]);

            return;
        }

        // Broken markup: send it again as plain text.
        if ($status === 400 && stripos($description, 'parse entities') !== false) {
            $plain = $client->sendMessage($this->chatId, html_entity_decode(strip_tags($this->text)), ['parse_mode' => null]);
            if (! $plain['ok']) {
                Log::warning('Telegram plain-text resend failed: '.($plain['description'] ?? $plain['status']));
            }

            return;
        }

        // Flood control: come back when Telegram says so.
        if ($status === 429 && ! $this->isSyncQueue()) {
            $this->release(((int) ($result['retry_after'] ?? 1)) + 1);

            return;
        }

        // Other 4xx errors will not succeed on retry.
        if ($status >= 400 && $status < 500) {
            Log::warning("Telegram message rejected ({$status}): {$description}");

            return;
        }

        // Network error or 5xx.
        if ($this->isSyncQueue()) {
            Log::warning("Telegram message failed ({$status}): {$description}");

            return;
        }

        throw new \RuntimeException("Telegram send failed ({$status}): {$description}");
    }

    protected function isSyncQueue(): bool
    {
        return config('queue.default') === 'sync' || $this->connection === 'sync';
    }
}
