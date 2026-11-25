<?php

namespace Tests\Unit;

use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Models\PriceAlert;
use App\Services\Notifications\TelegramMessageFormatter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

final class TelegramMessageFormatterTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_digest_formats_offer_link_and_plural_stops(): void
    {
        $message = (new TelegramMessageFormatter)->digest(new Collection([$this->offer(2, 'https://example.test/oferta')]), $this->monitoringRun());

        $this->assertStringContainsString('<b>R$ 2.500,00</b>', $message);
        $this->assertStringContainsString('2 escalas', $message);
        $this->assertStringContainsString('<a href="https://example.test/oferta">Consultar oferta</a>', $message);
    }

    public function test_no_offers_template_includes_collection_context(): void
    {
        $message = (new TelegramMessageFormatter)->noOffers($this->monitoringRun());

        $this->assertStringContainsString('Coleta concluída', $message);
        $this->assertStringContainsString('Próximo monitoramento: <b>12h</b>', $message);
    }

    public function test_target_alert_omits_comparison_without_a_valid_price_drop(): void
    {
        $alert = new PriceAlert(['alert_type' => 'target', 'current_price_brl' => 2500, 'previous_price_brl' => 2500]);
        $alert->created_at = Carbon::parse('2026-11-19 10:00:00', 'America/Sao_Paulo');
        $message = (new TelegramMessageFormatter)->priceAlert($alert, $this->itinerary(1));

        $this->assertStringContainsString('Preço-alvo atingido', $message);
        $this->assertStringNotContainsString('Economia:', $message);
        $this->assertStringContainsString('1 escala', $message);
    }

    public function test_drop_alert_shows_savings_and_escapes_dynamic_content(): void
    {
        $alert = new PriceAlert(['alert_type' => 'drop', 'current_price_brl' => 2500, 'previous_price_brl' => 3000]);
        $alert->created_at = Carbon::parse('2026-11-19 10:00:00', 'America/Sao_Paulo');
        $message = (new TelegramMessageFormatter)->priceAlert($alert, $this->itinerary(0, 'B<&', 'DUB', 'javascript:alert(1)'));

        $this->assertStringContainsString('Queda de preço detectada', $message);
        $this->assertStringContainsString('Economia: <b>R$ 500,00 (16,7%)</b>', $message);
        $this->assertStringContainsString('B&lt;&amp; → DUB', $message);
        $this->assertStringNotContainsString('Consultar oferta', $message);
    }

    public function test_test_template_is_clearly_a_simulation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'America/Sao_Paulo'));
        $message = (new TelegramMessageFormatter)->test();

        $this->assertStringContainsString('Teste de integração', $message);
        $this->assertStringContainsString('<b>simulação</b>', $message);
        $this->assertStringContainsString('Próximo monitoramento: <b>12h</b>', $message);
    }

    public function test_next_monitoring_wraps_to_midnight_after_the_evening_window(): void
    {
        $run = new MonitoringRun(['started_at' => Carbon::parse('2026-11-19 18:05:00', 'America/Sao_Paulo')]);

        $message = (new TelegramMessageFormatter)->noOffers($run);

        $this->assertStringContainsString('Próximo monitoramento: <b>00h</b>', $message);
    }

    public function test_paused_search_notification_escapes_the_reason(): void
    {
        $search = new FlightSearch(['name' => 'Dublin < teste', 'consecutive_failures' => 3]);

        $message = (new TelegramMessageFormatter)->searchPaused($search, 'Erro <temporário>');

        $this->assertStringContainsString('Pesquisa pausada', $message);
        $this->assertStringContainsString('Dublin &lt; teste', $message);
        $this->assertStringContainsString('Erro &lt;temporário&gt;', $message);
    }

    private function monitoringRun(): MonitoringRun
    {
        return new MonitoringRun(['started_at' => Carbon::parse('2026-11-19 10:00:00', 'America/Sao_Paulo')]);
    }

    private function offer(int $stops, ?string $bookingUrl = null): FlightPriceObservation
    {
        $result = new FlightSearchResult;
        $result->setRelation('itinerary', $this->itinerary($stops, 'BSB', 'DUB', $bookingUrl));
        $offer = new FlightPriceObservation(['total_price_brl' => 2500]);
        $offer->setRelation('result', $result);

        return $offer;
    }

    private function itinerary(int $stops, string $origin = 'BSB', string $destination = 'DUB', ?string $bookingUrl = null): FlightItinerary
    {
        return new FlightItinerary(['origin_iata' => $origin, 'destination_iata' => $destination, 'stops' => $stops, 'booking_url' => $bookingUrl]);
    }
}
