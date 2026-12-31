<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSupplierPriceWithExpensesToPurchaseLines extends Migration
{
    public function up()
    {
        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->decimal('supplier_price_with_expenses', 22, 4)->nullable()->after('pp_without_discount');
        });
    }

    public function down()
    {
        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->dropColumn('supplier_price_with_expenses');
        });
    }
}
