<?php

namespace App\Console\Commands;

use App\Services\Monitoring\PriceHistoryRetention;
use Illuminate\Console\Command;

final class RetainPriceHistory extends Command
{
    protected $signature = 'flights:retain-history {--days= : Dias para manter observações detalhadas}';

    protected $description = 'Consolida observações antigas por dia e remove detalhes já preservados';

    public function handle(PriceHistoryRetention $retention): int
    {
        $count = $retention->consolidate((int) ($this->option('days') ?: config('flights.price_detail_retention_days')));
        $this->info("Observações consolidadas: {$count}.");

        return self::SUCCESS;
    }
}
