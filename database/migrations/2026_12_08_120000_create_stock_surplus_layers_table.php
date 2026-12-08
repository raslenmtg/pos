<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_surplus_layers', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Deliberately no FK to stock_adjustment_lines: the source adjustment
            // may be deleted/recreated while this layer must retain historical cost.
            $table->unsignedInteger('source_stock_adjustment_line_id')->nullable()->index();
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('location_id')->index();
            $table->unsignedInteger('product_id')->index();
            $table->unsignedInteger('variation_id')->index();
            $table->decimal('quantity_added', 22, 4);
            $table->decimal('quantity_remaining', 22, 4);
            $table->decimal('unit_price', 22, 4)->nullable();
            $table->timestamps();

            $table->index(
                ['business_id', 'location_id', 'variation_id', 'quantity_remaining'],
                'stock_surplus_lookup_idx'
            );
        });

        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('source_stock_surplus_layer_id')
                ->nullable()
                ->after('purchase_line_id');
            $table->index('source_stock_surplus_layer_id', 'tspl_surplus_layer_idx');
        });
    }

    public function down()
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->dropIndex('tspl_surplus_layer_idx');
            $table->dropColumn('source_stock_surplus_layer_id');
        });

        Schema::dropIfExists('stock_surplus_layers');
    }
};
