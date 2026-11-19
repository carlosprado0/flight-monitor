<?php

namespace App\Console\Commands;

use App\Models\MonitoringRun;
use App\Services\Flights\FakeFlightProvider;
use App\Services\Flights\IgnavFlightProvider;
use App\Services\Monitoring\MonitoringOrchestrator;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Console\Command;

final class MonitorFlights extends Command
{
    protected $signature = 'flights:monitor {--dry-run} {--provider=fake} {--digest=auto} {--force}';

    protected $description = 'Collect flight prices synchronously with safe budgets.';

    public function handle(MonitoringOrchestrator $monitor, TelegramNotifier $telegram): int
    {
        $provider = $this->option('provider');
        if (! in_array($provider, ['fake', 'ignav'], true)) {
            return self::INVALID;
        }$timezone = config('flights.timezone');
        $slot = now($timezone)->format('Y-m-d-').(now($timezone)->hour < 13 ? '08' : '18');
        $run = MonitoringRun::where('slot', $slot)->first();
        if ($run?->status === 'completed' && ! $this->option('force')) {
            $this->info('Janela já executada.');

            return self::SUCCESS;
        }if ($this->option('dry-run')) {
            $this->info('Dry run: nenhuma consulta ou escrita executada.');

            return self::SUCCESS;
        }$run ??= new MonitoringRun(['slot' => $slot]);
        $run->fill(['origin' => 'manual', 'started_at' => now(), 'completed_at' => null, 'status' => 'running', 'provider' => $provider, 'request_count' => 0, 'error_code' => null, 'error_summary' => null, 'metrics' => null])->save();
        try {
            $flightProvider = $provider === 'fake' ? app(FakeFlightProvider::class) : app(IgnavFlightProvider::class);
            if ($flightProvider instanceof IgnavFlightProvider) {
                $flightProvider->setMonitoringRun($run);
            }
            $count = $monitor->run($run, $flightProvider);
            $run->update(['completed_at' => now(), 'status' => 'completed', 'request_count' => $count, 'metrics' => ['offers_saved' => $count]]);
            if ($provider === 'ignav' && ($this->option('digest') === 'yes' || ($this->option('digest') === 'auto' && str_ends_with($slot, '-08')))) {
                $telegram->sendDigest($run);
            }$this->info("Monitoramento concluído: {$count} observações.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $run->update(['completed_at' => now(), 'status' => 'failed', 'error_summary' => str($e->getMessage())->limit(300)]);
            $this->error('Monitoramento falhou: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
