<?php

namespace Tests\Unit;

use App\Services\Flights\BrazilianCurrencyConverter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BrazilianCurrencyConverterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_it_converts_a_foreign_currency_using_the_closing_ptax_quote(): void
    {
        Http::fake(['olinda.bcb.gov.br/*' => Http::response([
            'value' => [
                ['tipoBoletim' => 'Abertura', 'cotacaoVenda' => 5.10],
                ['tipoBoletim' => 'Fechamento', 'cotacaoVenda' => 5.25],
            ],
        ])]);

        $result = (new BrazilianCurrencyConverter)->convert('usd', 100, CarbonImmutable::parse('2026-11-20 12:00:00', 'America/Sao_Paulo'));

        $this->assertSame(525.0, $result['price_brl']);
        $this->assertSame(5.25, $result['rate']);
        $this->assertSame('Banco Central do Brasil (PTAX)', $result['source']);
        Http::assertSentCount(1);
    }

    public function test_it_keeps_brl_without_an_external_request(): void
    {
        Http::fake();

        $result = (new BrazilianCurrencyConverter)->convert('BRL', 123.45);

        $this->assertSame(123.45, $result['price_brl']);
        $this->assertSame(1.0, $result['rate']);
        Http::assertNothingSent();
    }
}
