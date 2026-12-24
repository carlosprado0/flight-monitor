<?php

namespace App\Console\Commands;

use App\Models\MonitoringRun;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class DiagnoseFlightMonitor extends Command
{
    protected $signature = 'flights:diagnose {--telegram : Envia uma única mensagem de teste ao Telegram}';

    protected $description = 'Valida banco e configuração sem consultar a API de voos.';

    public function handle(TelegramNotifier $telegram): int
    {
        $failed = false;
        try {
            DB::select('select 1');
            $this->components->info('Banco: disponível.');
        } catch (\Throwable) {
            $this->components->error('Banco: indisponível.');
            $failed = true;
        }

        $this->line('Ignav: '.(config('flights.ignav.enabled') && filled(config('flights.ignav.key')) ? 'configurada' : 'incompleta ou desabilitada').'.');
        $this->line('Telegram: '.(filled(config('flights.telegram.token')) && filled(config('flights.telegram.chat_id')) ? 'configurado' : 'incompleto').'.');
        try {
            $this->line('Última coleta: '.(MonitoringRun::query()->where('status', 'completed')->latest('completed_at')->value('completed_at') ?? 'nenhuma').'.');
        } catch (\Throwable) {
            $this->line('Última coleta: indisponível enquanto o banco não responde.');
        }

        if ($this->option('telegram')) {
            if (! $telegram->sendTest()) {
                $this->components->error('Telegram: não foi possível enviar o teste.');
                $failed = true;
            } else {
                $this->components->info('Telegram: mensagem de teste enviada.');
            }
        } else {
            $this->line('Telegram: nenhum envio feito. Use --telegram para testar.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
