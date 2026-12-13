<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Per user, per event type: on/off and an optional numeric threshold.
 */
class TelegramNotificationSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'enabled' => 'boolean',
    ];
}
