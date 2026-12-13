<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Last alerted stock state ("low" or "out") of a variation at a location.
 * A row exists only while the product is low or out; it is removed when stock recovers.
 */
class TelegramStockState extends Model
{
    protected $guarded = ['id'];
}
