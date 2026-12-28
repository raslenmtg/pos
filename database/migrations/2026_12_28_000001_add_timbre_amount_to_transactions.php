<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('timbre_amount', 22, 4)->default(0)->after('tax_amount');
        });

        // Existing purchases had the timbre added only when the business had it enabled.
        DB::statement("UPDATE transactions AS t
            INNER JOIN business AS b ON b.id = t.business_id
            SET t.timbre_amount = COALESCE(b.timbre_value, 0)
            WHERE t.type = 'purchase' AND b.enable_timbre = 1");
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('timbre_amount');
        });
    }
};
