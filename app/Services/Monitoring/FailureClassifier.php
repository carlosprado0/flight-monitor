<?php

namespace App\Services\Monitoring;

use Illuminate\Http\Client\ConnectionException;

final class FailureClassifier
{
    /** @return array{code:string,global:bool,counts_as_failure:bool} */
    public function classify(\Throwable $exception): array
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'não encontrou tarifas')) {
            return ['code' => 'no_fares', 'global' => false, 'counts_as_failure' => false];
        }
        if (str_contains($message, 'Teto diário Ignav atingido')) {
            return ['code' => 'daily_budget_exhausted', 'global' => false, 'counts_as_failure' => false];
        }
        if (str_contains($message, 'Orçamento Ignav')) {
            return ['code' => 'budget_exhausted', 'global' => true, 'counts_as_failure' => false];
        }
        if (str_contains($message, 'recusou a credencial') || str_contains($message, 'Consultas reais Ignav')) {
            return ['code' => 'provider_credentials', 'global' => true, 'counts_as_failure' => false];
        }
        if (str_contains($message, 'limitou as consultas')) {
            return ['code' => 'provider_rate_limited', 'global' => true, 'counts_as_failure' => false];
        }
        if ($exception instanceof ConnectionException || str_contains($message, 'Ignav indisponível')) {
            return ['code' => 'provider_unavailable', 'global' => true, 'counts_as_failure' => false];
        }
        if (str_contains($message, 'Limite diário desta pesquisa')) {
            return ['code' => 'search_request_limit', 'global' => false, 'counts_as_failure' => false];
        }

        return ['code' => 'search_error', 'global' => false, 'counts_as_failure' => true];
    }
}
