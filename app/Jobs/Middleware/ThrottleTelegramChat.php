<?php

namespace App\Jobs\Middleware;

use Illuminate\Support\Facades\Cache;

/**
 * Telegram allows roughly one message per second to the same chat.
 * Jobs for the same chat are spaced one second apart; with the sync queue there is nothing to space.
 */
class ThrottleTelegramChat
{
    protected $chatId;

    public function __construct($chatId)
    {
        $this->chatId = (string) $chatId;
    }

    public function handle($job, $next)
    {
        if (config('queue.default') === 'sync') {
            return $next($job);
        }

        if (! Cache::add('telegram_chat_throttle:'.$this->chatId, 1, 1)) {
            return $job->release(1);
        }

        return $next($job);
    }
}
