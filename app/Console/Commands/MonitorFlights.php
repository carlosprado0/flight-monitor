<?php

namespace App\Console\Commands;

use App\Jobs\RunFlightMonitoring;
use App\Models\MonitoringRun;
use App\Services\Flights\FakeFlightProvider;
use App\Services\Flights\IgnavFlightProvider;
use App\Services\Monitoring\FailureClassifier;
use App\Services\Monitoring\MonitoringOrchestrator;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class MonitorFlights extends Command
{
    protected $signature = 'flights:monitor {--dry-run} {--provider=fake} {--digest=auto} {--force} {--queued : Enfileira a coleta no driver configurado}';

    protected $description = 'Collect flight prices synchronously with safe budgets.';

    public function handle(MonitoringOrchestrator $monitor, TelegramNotifier $telegram, FailureClassifier $failures): int
    {
        $provider = $this->option('provider');
        if (! in_array($provider, ['fake', 'ignav'], true)) {
            return self::INVALID;
        }
        if ($this->option('queued')) {
            RunFlightMonitoring::dispatch($provider, $this->option('digest'));
            $this->info('Coleta enviada para a fila.');

            return self::SUCCESS;
        }
        $lock = Cache::lock('flight-monitor:monitor', max(60, (int) config('flights.monitor_lock_seconds')));
        if (! $lock->get()) {
            Log::notice('flight_monitor.skipped_locked', ['provider' => $provider]);
            $this->info('Outra coleta deste provedor já está em andamento.');

            return self::SUCCESS;
        }
        try {
            return $this->runMonitor($monitor, $telegram, $failures, $provider);
        } finally {
            $lock->release();
        }
    }

    private function runMonitor(MonitoringOrchestrator $monitor, TelegramNotifier $telegram, FailureClassifier $failures, string $provider): int
    {
        $now = now(config('flights.timezone'));
        $hours = collect(config('flights.monitor_hours', [0, 6, 12, 18]))->map(fn ($hour) => (int) $hour)->sort()->values();
        $slotHour = $hours->filter(fn (int $hour) => $hour <= $now->hour)->last() ?? $hours->first();
        $slot = $now->format('Y-m-d-').'-'.str_pad((string) $slotHour, 2, '0', STR_PAD_LEFT);
        $run = MonitoringRun::where('slot', $slot)->first();
        if ($run?->status === 'completed' && ! $this->option('force')) {
            $this->info('Janela já executada.');

            return self::SUCCESS;
        }
        if ($this->option('dry-run')) {
            $this->info('Dry run: nenhuma consulta ou escrita executada.');

            return self::SUCCESS;
        }
        $run ??= new MonitoringRun(['slot' => $slot]);
        $run->fill(['origin' => 'manual', 'started_at' => now(), 'completed_at' => null, 'status' => 'running', 'provider' => $provider, 'request_count' => 0, 'error_code' => null, 'error_summary' => null, 'metrics' => null])->save();
        $startedAt = microtime(true);
        Log::info('flight_monitor.run.started', ['monitoring_run_id' => $run->id, 'provider' => $provider, 'slot' => $slot]);
        try {
            $flightProvider = $provider === 'fake' ? app(FakeFlightProvider::class) : app(IgnavFlightProvider::class);
            if ($flightProvider instanceof IgnavFlightProvider) {
                $flightProvider->setMonitoringRun($run);
            }
            $count = $monitor->run($run, $flightProvider);
            $run->update(['completed_at' => now(), 'status' => 'completed', 'request_count' => $count, 'metrics' => $monitor->metrics()]);
            Log::info('flight_monitor.run.completed', ['monitoring_run_id' => $run->id, 'provider' => $provider, 'slot' => $slot, 'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000), 'metrics' => $monitor->metrics()]);
            $digestHour = $this->digestHour();
            if ($provider === 'ignav' && ($this->option('digest') === 'yes' || ($this->option('digest') === 'auto' && $slotHour === $digestHour))) {
                $telegram->sendDigest($run);
            }
            $this->info("Monitoramento concluído: {$count} observações.");

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $failure = $failures->classify($exception);
            $run->update(['completed_at' => now(), 'status' => 'failed', 'error_code' => $failure['code'], 'error_summary' => str($exception->getMessage())->limit(300)]);
            Log::error('flight_monitor.run.failed', ['monitoring_run_id' => $run->id, 'provider' => $provider, 'slot' => $slot, 'failure_code' => $failure['code'], 'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000), 'message' => str($exception->getMessage())->limit(300)]);
            $this->error('Monitoramento falhou: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function digestHour(): int
    {
        return (int) explode(':', (string) config('flights.digest_time', '06:00'), 2)[0];
    }
}
