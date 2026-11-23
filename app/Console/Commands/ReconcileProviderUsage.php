<?php

namespace App\Console\Commands;

use App\Services\Budget\ApiUsageLimiter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

final class ReconcileProviderUsage extends Command
{
    protected $signature = 'flights:reconcile-provider-usage {consumed : Total exibido no painel do provedor} {--date= : Data YYYY-MM-DD; padrão hoje}';

    protected $description = 'Registra o consumo informado pelo painel da Ignav para auditoria';

    public function handle(ApiUsageLimiter $limiter): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today();
        $limiter->recordProviderConsumption((int) $this->argument('consumed'), $date);
        $this->info('Consumo do provedor registrado.');

        return self::SUCCESS;
    }
}
