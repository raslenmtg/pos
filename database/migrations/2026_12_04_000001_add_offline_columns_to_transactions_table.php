<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Offline POS: every sale recorded offline carries a UUID made on the till. The unique index is what
     * makes the sync idempotent: sending the same sale twice (lost response, retry, two tabs) can only
     * ever create ONE transaction. MySQL allows many NULLs in a unique index, so normal sales are untouched.
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->char('offline_uuid', 36)->nullable()->after('invoice_no');
            // JSON text: local ticket reference, time on the till, totals the till computed, warnings found at replay
            $table->text('offline_meta')->nullable()->after('offline_uuid');
            $table->unique(['business_id', 'offline_uuid'], 'transactions_business_offline_uuid_unique');
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_business_offline_uuid_unique');
            $table->dropColumn(['offline_uuid', 'offline_meta']);
        });
    }
};
