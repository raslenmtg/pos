<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterTransactionsStatusAllowOnline extends Migration
{
    public function up()
    {
        if (DB::getDriverName() !== 'mysql') {
            // SQLite stores status as TEXT and does not need a restrictive CHECK
            // constraint for the optional online-store status.
            return;
        }

        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_status_check');
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check CHECK (status IN ('received','pending','ordered','draft','final','online'))");
    }

    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_status_check');
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check CHECK (status IN ('received','pending','ordered','draft','final'))");
    }
}
