<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Follow-up to 2026_12_09_090000_remap_default_pos_keyboard_shortcuts.
 *
 * That migration only converted businesses whose POS shortcuts matched the old defaults exactly.
 * Any business that ever saved its Business Settings also stores extra keys (e.g. "weighing_scale": null),
 * so it was skipped and kept the old shift+letter / F2 / F4 shortcuts.
 *
 * This one converts each shortcut on its own: a key is changed only when it still holds its old default.
 * Customised keys, blank keys and any extra keys are left untouched.
 */
class RemapPosKeyboardShortcutsPerKey extends Migration
{
    // key => [old default, new default]
    private const MAP = [
        'express_checkout' => ['shift+e', 'alt+x'],
        'pay_n_ckeckout' => ['shift+p', 'alt+p'],
        'draft' => ['shift+d', 'alt+b'],
        'cancel' => ['shift+c', 'alt+c'],
        'edit_discount' => ['shift+i', 'alt+i'],
        'edit_order_tax' => ['shift+t', 'alt+t'],
        'add_payment_row' => ['shift+r', 'alt+r'],
        'finalize_payment' => ['shift+f', 'alt+enter'],
        'recent_product_quantity' => ['f2', 'alt+q'],
        'add_new_product' => ['f4', 'alt+s'],
    ];

    public function up()
    {
        $this->remap(true);
    }

    public function down()
    {
        $this->remap(false);
    }

    private function remap(bool $forward)
    {
        DB::table('business')
            ->select('id', 'keyboard_shortcuts')
            ->whereNotNull('keyboard_shortcuts')
            ->orderBy('id')
            ->chunkById(100, function ($businesses) use ($forward) {
                foreach ($businesses as $business) {
                    $converted = $this->convert($business->keyboard_shortcuts, $forward);

                    if ($converted !== null) {
                        DB::table('business')
                            ->where('id', $business->id)
                            ->update(['keyboard_shortcuts' => $converted]);
                    }
                }
            });
    }

    /**
     * Returns the converted JSON, or null when nothing needs to change.
     */
    private function convert($json, bool $forward)
    {
        $shortcuts = json_decode($json, true);

        if (! is_array($shortcuts) || ! isset($shortcuts['pos']) || ! is_array($shortcuts['pos'])) {
            return null;
        }

        $changed = false;

        foreach (self::MAP as $key => [$old, $new]) {
            $from = $forward ? $old : $new;
            $to = $forward ? $new : $old;

            if (($shortcuts['pos'][$key] ?? null) === $from) {
                $shortcuts['pos'][$key] = $to;
                $changed = true;
            }
        }

        return $changed ? json_encode($shortcuts) : null;
    }
}
