<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stores the year invoice_count belongs to, so year based schemes
     * can restart their numbering on the first sale of a new year.
     */
    public function up()
    {
        Schema::table('invoice_schemes', function (Blueprint $table) {
            $table->unsignedSmallInteger('count_year')->nullable()->after('invoice_count');
        });

        $year = (int) date('Y');
        $separator = config('constants.invoice_scheme_separator');

        foreach (DB::table('invoice_schemes')->where('scheme_type', 'year')->get() as $scheme) {
            //If numbers for the current year were already issued, the counter must not be reset.
            $used_this_year = DB::table('transactions')
                ->where('business_id', $scheme->business_id)
                ->where('invoice_no', 'like', addcslashes($scheme->prefix.$year.$separator, '%_\\').'%')
                ->exists();

            DB::table('invoice_schemes')
                ->where('id', $scheme->id)
                ->update(['count_year' => $used_this_year ? $year : $year - 1]);
        }
    }

    public function down()
    {
        Schema::table('invoice_schemes', function (Blueprint $table) {
            $table->dropColumn('count_year');
        });
    }
};
