<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceStockAdjustmentLineIdToTransactionSellLinesPurchaseLines extends Migration
{
    public function up()
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->unsignedInteger('source_stock_adjustment_line_id')->nullable()->after('purchase_line_id');
            $table->index('source_stock_adjustment_line_id', 'tspl_source_stock_adjustment_line_id_idx');
        });
    }

    public function down()
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->dropIndex('tspl_source_stock_adjustment_line_id_idx');
            $table->dropColumn('source_stock_adjustment_line_id');
        });
    }
}
