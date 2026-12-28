<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transactions MODIFY COLUMN type VARCHAR(191) DEFAULT NULL');
            DB::statement('ALTER TABLE transactions ADD INDEX (type)');
            DB::statement('ALTER TABLE transactions CHANGE location_id location_id INT(10) UNSIGNED NULL');
        }
        // The SQLite schema already has the transactions.type index from the
        // earlier index migration, so it must not be created a second time.
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
};
