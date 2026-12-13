<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around the Telegram Bot API.
 *
 * Never throws: every method returns an array
 *   ['ok' => bool, 'status' => int, 'description' => ?string, 'retry_after' => ?int, 'result' => mixed]
 *
 * Error messages are scrubbed of the bot token (Laravel's connection exceptions include the full
 * request URL, which contains the token).
 */
class TelegramClient
{
    public function token(): ?string
    {
        $token = config('services.telegram.bot_token');

        return empty($token) ? null : (string) $token;
    }

    public function isConfigured(): bool
    {
        return $this->token() !== null;
    }

    /**
     * Send a text message (HTML parse mode).
     */
    public function sendMessage($chat_id, string $text, array $extra = []): array
    {
        $params = array_merge([
            'chat_id' => $chat_id,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ], $extra);

        // An explicit null removes the option (e.g. parse_mode => null sends plain text).
        $params = array_filter($params, function ($value) {
            return $value !== null;
        });

        return $this->call('sendMessage', $params);
    }

    /**
     * Call any Bot API method.
     */
    public function call(string $method, array $params = []): array
    {
        $token = $this->token();

        if ($token === null) {
            return $this->failure(0, 'Telegram bot token is not configured.');
        }

        try {
            $response = Http::timeout(8)
                ->asJson()
                ->post("https://api.telegram.org/bot{$token}/{$method}", $params);

            $json = $response->json();
            $json = is_array($json) ? $json : [];

            return [
                'ok' => $response->successful() && ! empty($json['ok']),
                'status' => $response->status(),
                'description' => $json['description'] ?? null,
                'retry_after' => $json['parameters']['retry_after'] ?? null,
                'result' => $json['result'] ?? null,
            ];
        } catch (\Throwable $e) {
            return $this->failure(0, $this->scrub($e->getMessage(), $token));
        }
    }

    protected function failure(int $status, string $description): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'description' => $description,
            'retry_after' => null,
            'result' => null,
        ];
    }

    protected function scrub(string $message, string $token): string
    {
        return str_replace($token, '***', $message);
    }
}
