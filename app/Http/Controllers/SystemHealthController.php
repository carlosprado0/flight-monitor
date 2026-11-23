<?php

namespace App\Http\Controllers;

use App\Models\MonitoringRun;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;

final class SystemHealthController extends Controller
{
    public function __invoke(Migrator $migrator)
    {
        $components = [];
        $healthy = true;

        try {
            DB::select('select 1');
            $components['database'] = 'ok';
            $ran = $migrator->getRepository()->getRan();
            $pending = array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $ran);
            $components['migrations'] = $pending === [] ? 'ok' : 'pending';
            $components['pending_migrations'] = count($pending);
            $healthy = $healthy && $pending === [];
        } catch (\Throwable) {
            $components['database'] = 'unavailable';
            $components['migrations'] = 'unknown';
            $healthy = false;
        }

        try {
            $lastRun = $components['database'] === 'ok'
                ? MonitoringRun::query()->where('status', 'completed')->latest('completed_at')->first()
                : null;
        } catch (\Throwable) {
            $components['monitoring'] = 'unavailable';
            $lastRun = null;
            $healthy = false;
        }
        $stale = $lastRun && $lastRun->completed_at?->lt(now()->subHours(max(1, (int) config('flights.health_max_last_success_hours'))));
        $components['monitoring'] ??= $lastRun === null ? 'not_started' : ($stale ? 'stale' : 'ok');
        $healthy = $healthy && ! $stale;

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checked_at' => now()->toIso8601String(),
            'components' => $components,
            'last_success_at' => $lastRun?->completed_at?->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
