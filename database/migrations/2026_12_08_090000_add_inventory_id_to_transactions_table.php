<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Links the opening_stock "lot" created for an inventory surplus to its inventory,
     * so the lot can be reversed when the inventory is edited or deleted.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasColumn('transactions', 'inventory_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('inventory_id')->nullable()->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('transactions', 'inventory_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropIndex(['inventory_id']);
                $table->dropColumn('inventory_id');
            });
        }
    }
};
