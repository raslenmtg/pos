<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * One-time token behind the "Connect Telegram" deep link. Only the sha256 hash is stored.
 */
class TelegramLinkToken extends Model
{
    protected $guarded = ['id'];

    protected $dates = ['expires_at', 'used_at'];
}
