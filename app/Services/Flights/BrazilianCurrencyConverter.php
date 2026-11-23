<?php

namespace App\Services\Flights;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class BrazilianCurrencyConverter
{
    /** @return array{price_brl:float,rate:float,source:string,observed_at:CarbonImmutable}|null */
    public function convert(string $currency, float $amount, ?DateTimeInterface $observedAt = null): ?array
    {
        $currency = strtoupper($currency);
        if ($currency === 'BRL') {
            return ['price_brl' => $amount, 'rate' => 1.0, 'source' => 'provider', 'observed_at' => CarbonImmutable::now()];
        }

        $date = CarbonImmutable::instance($observedAt ?? now())->setTimezone('America/Sao_Paulo');
        for ($daysBack = 0; $daysBack < 7; $daysBack++) {
            $quotedAt = $date->subDays($daysBack);
            try {
                $quote = Cache::remember("ptax:{$currency}:{$quotedAt->toDateString()}", now()->addDay(), function () use ($currency, $quotedAt) {
                    $response = Http::baseUrl('https://olinda.bcb.gov.br/olinda/servico/PTAX/versao/v1/odata')
                        ->acceptJson()
                        ->timeout(10)
                        ->get('CotacaoMoedaDia(moeda=@moeda,dataCotacao=@dataCotacao)', [
                            '@moeda' => "'{$currency}'",
                            '@dataCotacao' => "'{$quotedAt->format('m-d-Y')}'",
                            '$format' => 'json',
                        ]);

                    if (! $response->successful()) {
                        return null;
                    }

                    return collect($response->json('value', []))
                        ->first(fn (array $item) => ($item['tipoBoletim'] ?? null) === 'Fechamento');
                });
            } catch (\Throwable) {
                return null;
            }
            if (is_array($quote) && is_numeric($quote['cotacaoVenda'] ?? null)) {
                $rate = (float) $quote['cotacaoVenda'];

                return ['price_brl' => round($amount * $rate, 2), 'rate' => $rate, 'source' => 'Banco Central do Brasil (PTAX)', 'observed_at' => $quotedAt];
            }
        }

        return null;
    }
}
