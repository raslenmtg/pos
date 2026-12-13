<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A Telegram private chat linked to one Simplex user.
 */
class TelegramLink extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
