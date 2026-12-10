<?php

namespace App\Exceptions;

use Throwable;

/**
 * Raised for purchase errors whose message is meant to be shown to the user
 * (invalid unit, linked order mismatch...). Any other exception is logged and
 * replaced by a generic message, see userMessage().
 */
class PurchaseException extends \RuntimeException
{
    /**
     * Message that is safe to send to the browser for the given exception.
     */
    public static function userMessage(Throwable $e): string
    {
        if ($e instanceof self || $e instanceof PurchaseSellMismatch) {
            return $e->getMessage();
        }

        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return $e->validator->errors()->first();
        }

        return __('messages.something_went_wrong');
    }
}
