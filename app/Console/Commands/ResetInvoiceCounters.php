<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetInvoiceCounters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pos:resetInvoiceCounters {id?* : Invoice scheme ids, all year schemes if empty}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restart invoice numbering of year based invoice schemes';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $ids = $this->argument('id');

        $count = DB::table('invoice_schemes')
            ->where('scheme_type', 'year')
            ->when(! empty($ids), function ($query) use ($ids) {
                $query->whereIn('id', $ids);
            })
            ->update(['invoice_count' => 0]);

        $this->info("Reset {$count} invoice scheme(s).");

        return 0;
    }
}
