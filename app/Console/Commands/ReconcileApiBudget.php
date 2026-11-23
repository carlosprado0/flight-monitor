<?php

namespace App\Console\Commands;

use App\Services\Budget\ApiUsageLimiter;
use Illuminate\Console\Command;

final class ReconcileApiBudget extends Command
{
    protected $signature = 'flights:reconcile-budget {--minutes=30 : Idade mínima, em minutos, de uma reserva pendente}';

    protected $description = 'Reconcilia reservas de orçamento deixadas por execuções interrompidas';

    public function handle(ApiUsageLimiter $limiter): int
    {
        $count = $limiter->reconcileInterrupted((int) $this->option('minutes'));
        $this->info("Reservas reconciliadas: {$count}.");

        return self::SUCCESS;
    }
}
