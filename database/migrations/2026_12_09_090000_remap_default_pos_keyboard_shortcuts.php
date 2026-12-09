<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves businesses that still use the old default POS shortcuts (shift+letter, F2, F4)
 * to the new Alt-based defaults. Businesses that customised their shortcuts are left untouched.
 */
class RemapDefaultPosKeyboardShortcuts extends Migration
{
    private const OLD = [
        'express_checkout' => 'shift+e',
        'pay_n_ckeckout' => 'shift+p',
        'draft' => 'shift+d',
        'cancel' => 'shift+c',
        'edit_discount' => 'shift+i',
        'edit_order_tax' => 'shift+t',
        'add_payment_row' => 'shift+r',
        'finalize_payment' => 'shift+f',
        'recent_product_quantity' => 'f2',
        'add_new_product' => 'f4',
    ];

    private const NEW = [
        'express_checkout' => 'alt+x',
        'pay_n_ckeckout' => 'alt+p',
        'draft' => 'alt+b',
        'cancel' => 'alt+c',
        'edit_discount' => 'alt+i',
        'edit_order_tax' => 'alt+t',
        'add_payment_row' => 'alt+r',
        'finalize_payment' => 'alt+enter',
        'recent_product_quantity' => 'alt+q',
        'add_new_product' => 'alt+s',
    ];

    public function up()
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down()
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(array $from, array $to)
    {
        DB::table('business')
            ->select('id', 'keyboard_shortcuts')
            ->whereNotNull('keyboard_shortcuts')
            ->orderBy('id')
            ->chunkById(100, function ($businesses) use ($from, $to) {
                foreach ($businesses as $business) {
                    $shortcuts = json_decode($business->keyboard_shortcuts, true);

                    //Only touch businesses whose POS shortcuts are exactly the untouched defaults
                    if (! is_array($shortcuts) || ! isset($shortcuts['pos']) || $shortcuts['pos'] != $from) {
                        continue;
                    }

                    $shortcuts['pos'] = $to;

                    DB::table('business')
                        ->where('id', $business->id)
                        ->update(['keyboard_shortcuts' => json_encode($shortcuts)]);
                }
            });
    }
}
