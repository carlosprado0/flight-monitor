<?php

namespace Tests\Unit;

use App\Services\Monitoring\FailureClassifier;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
use Tests\TestCase;

final class FailureClassifierTest extends TestCase
{
    public function test_no_fares_is_not_a_search_failure(): void
    {
        $failure = (new FailureClassifier)->classify(new RuntimeException('Ignav não encontrou tarifas para o período solicitado.'));

        $this->assertSame('no_fares', $failure['code']);
        $this->assertFalse($failure['global']);
        $this->assertFalse($failure['counts_as_failure']);
    }

    public function test_provider_credentials_and_network_failures_are_global(): void
    {
        $classifier = new FailureClassifier;

        $this->assertSame('provider_credentials', $classifier->classify(new RuntimeException('Ignav recusou a credencial.'))['code']);
        $this->assertSame('provider_unavailable', $classifier->classify(new ConnectionException('Network unavailable'))['code']);
    }

    public function test_daily_budget_exhaustion_stops_a_run_without_marking_it_as_failed(): void
    {
        $failure = (new FailureClassifier)->classify(new RuntimeException('Teto diário Ignav atingido.'));

        $this->assertSame('daily_budget_exhausted', $failure['code']);
        $this->assertFalse($failure['global']);
        $this->assertFalse($failure['counts_as_failure']);
    }

    public function test_unknown_errors_remain_scoped_to_one_search(): void
    {
        $failure = (new FailureClassifier)->classify(new RuntimeException('Formato inesperado da rota.'));

        $this->assertSame('search_error', $failure['code']);
        $this->assertFalse($failure['global']);
        $this->assertTrue($failure['counts_as_failure']);
    }
}
