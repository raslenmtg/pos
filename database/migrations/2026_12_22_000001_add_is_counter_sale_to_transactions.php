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
            $table->boolean('is_counter_sale')->default(0)->after('location_id');
        });

        // Existing counter sales created before this flag was introduced had no invoice number.
        DB::table('transactions')
            ->where('type', 'sell')
            ->whereNull('invoice_no')
            ->update(['is_counter_sale' => 1]);
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('is_counter_sale');
        });
    }
};
