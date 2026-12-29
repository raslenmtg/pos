<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('cash_register_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('transaction_payment_id')->nullable()->after('transaction_id');
            $table->index('transaction_payment_id', 'crt_transaction_payment_id_index');
        });
    }

    public function down()
    {
        Schema::table('cash_register_transactions', function (Blueprint $table) {
            $table->dropIndex('crt_transaction_payment_id_index');
            $table->dropColumn('transaction_payment_id');
        });
    }
};
