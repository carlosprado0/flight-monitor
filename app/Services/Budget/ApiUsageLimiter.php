<?php

namespace App\Services\Budget;

use App\Models\ApiBudget;
use App\Models\ProviderApiUsage;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ApiUsageLimiter
{
    public function reserve(string $provider = 'ignav', ?string $monitoringRunId = null, string $category = 'fare_search'): ProviderApiUsage
    {
        if (! config('flights.ignav.enabled') || ! config('flights.ignav.key')) {
            throw new RuntimeException('Consultas reais Ignav estão desabilitadas.');
        }

        $limit = (int) config('flights.ignav.daily_limit');
        $remaining = (int) config('flights.ignav.remaining_free');
        if ($limit < 1 || $remaining < 1) {
            throw new RuntimeException('Orçamento Ignav não configurado ou esgotado.');
        }

        return DB::transaction(function () use ($provider, $limit, $remaining, $monitoringRunId, $category) {
            $allowance = min($limit, $remaining);
            $budget = ApiBudget::query()->lockForUpdate()->firstOrCreate(['provider' => $provider, 'effective_date' => today()], ['configured_allowance' => $allowance]);
            $budget->update(['configured_allowance' => $allowance]);
            if ($budget->requests_reserved >= $allowance) {
                throw new RuntimeException('Teto diário Ignav atingido.');
            }
            $budget->increment('requests_reserved');

            return ProviderApiUsage::create([
                'provider' => $provider,
                'request_category' => $category,
                'requested_at' => now(),
                'success_status' => null,
                'billable_assumed' => true,
                'reserved_units' => 1,
                'units_reconciled' => 0,
                'monitoring_run_id' => $monitoringRunId,
            ]);
        });
    }

    public function consume(ProviderApiUsage $usage, ?int $httpStatus = null): void
    {
        $usage->update([
            'success_status' => true,
            'provider_http_status' => $httpStatus,
            'units_reconciled' => 1,
        ]);
        ApiBudget::query()->where(['provider' => $usage->provider, 'effective_date' => today()])->increment('requests_consumed');
    }

    public function fail(ProviderApiUsage $usage, ?int $httpStatus = null): void
    {
        $usage->update([
            'success_status' => false,
            'provider_http_status' => $httpStatus,
            'units_reconciled' => 1,
        ]);
    }
}
