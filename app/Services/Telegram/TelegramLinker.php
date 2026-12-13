<?php

namespace App\Services\Telegram;

use App\TelegramLink;
use App\TelegramLinkToken;
use App\User;
use Illuminate\Support\Str;

/**
 * One-time deep link flow:
 *   1. a logged-in user clicks "Connect Telegram"      -> createDeepLink()
 *   2. they open t.me/<bot>?start=<token> and press Start
 *   3. the webhook receives "/start <token>"            -> consume()
 *
 * Only the sha256 hash of the token is stored, tokens expire and are single use. The business is
 * always taken from the token's owner, never from anything typed in the chat.
 */
class TelegramLinker
{
    /**
     * Create a fresh token for the user and return the t.me link, or null when the bot username is not configured.
     */
    public function createDeepLink(User $user): ?array
    {
        $bot = ltrim((string) config('services.telegram.bot_username'), '@');
        if ($bot === '') {
            return null;
        }

        $ttl = (int) config('telegram_notifications.link_token_ttl_minutes', 15);

        // Only the latest link stays valid.
        TelegramLinkToken::where('user_id', $user->id)->whereNull('used_at')->delete();

        $token = Str::random(40);

        TelegramLinkToken::create([
            'business_id' => $user->business_id,
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes($ttl),
        ]);

        return [
            'url' => 'https://t.me/'.$bot.'?start='.$token,
            'expires_in_minutes' => $ttl,
        ];
    }

    /**
     * Turn a valid token into a link between the Telegram chat and the user.
     * Returns the link, or null when the token is unknown, expired or already used.
     */
    public function consume(string $token, string $chat_id, ?string $tg_username): ?TelegramLink
    {
        if (! preg_match('/^[A-Za-z0-9_-]{20,64}$/', $token)) {
            return null;
        }

        $record = TelegramLinkToken::where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (empty($record)) {
            return null;
        }

        $user = User::where('id', $record->user_id)
            ->where('business_id', $record->business_id)
            ->first();

        if (empty($user)) {
            return null;
        }

        $record->used_at = now();
        $record->save();

        // A chat belongs to a single user: drop any previous owner of this chat.
        TelegramLink::where('chat_id', $chat_id)->where('user_id', '!=', $user->id)->delete();

        return TelegramLink::updateOrCreate(
            ['user_id' => $user->id],
            [
                'business_id' => $user->business_id,
                'chat_id' => $chat_id,
                'tg_username' => $tg_username,
                'is_active' => true,
            ]
        );
    }

    /**
     * Remove every link of a chat (the /stop command, or the user blocked the bot).
     */
    public function unlinkChat(string $chat_id): int
    {
        return TelegramLink::where('chat_id', $chat_id)->delete();
    }
}
