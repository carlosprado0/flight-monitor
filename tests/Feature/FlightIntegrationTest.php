<?php

namespace Tests\Feature;

use App\Models\ApiBudget;
use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Models\ProviderApiUsage;
use App\Models\User;
use App\Services\Budget\ApiUsageLimiter;
use App\Services\Flights\IgnavFlightProvider;
use App\Services\Monitoring\CollectionPlanner;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('integration')]
final class FlightIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_users_can_open_their_flight_and_the_public_detail_link(): void
    {
        [$user, $result] = $this->createResult();

        $this->actingAs($user)->get("/flights/{$result->id}")->assertOk();
        $this->withHeader('X-Inertia', 'true')->get('/shared/flights/'.$result->ensureShareToken())
            ->assertOk()
            ->assertSee('example.test/reserva');
    }

    public function test_owner_can_revoke_a_public_flight_link(): void
    {
        [$user, $result] = $this->createResult();
        $token = $result->ensureShareToken();

        $this->actingAs($user)->delete("/flights/{$result->id}/share")->assertRedirect();
        $this->get('/shared/flights/'.$token)->assertNotFound();
    }

    public function test_expired_public_flight_link_is_not_available(): void
    {
        [$user, $result] = $this->createResult();
        $result->update(['share_token' => $result->ensureShareToken(), 'share_expires_at' => now()->subMinute()]);

        $this->get('/shared/flights/'.$result->share_token)->assertNotFound();
    }

    public function test_dashboard_loads_with_the_pooled_database_configuration(): void
    {
        [$user] = $this->createResult();
        config()->set('database.connections.pgsql.options', []);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_flights_default_to_offers_at_or_below_the_search_target(): void
    {
        [$user, $withinTarget] = $this->createResult();
        $withinTarget->search->update(['target_price_brl' => 4500]);
        $run = MonitoringRun::create(['origin' => 'test', 'slot' => 'target-filter', 'started_at' => now(), 'status' => 'completed', 'provider' => 'ignav']);
        $this->observe($withinTarget, $run, 4400);

        $aboveTargetItinerary = FlightItinerary::create([
            'provider' => 'ignav', 'provider_itinerary_id' => 'offer-above-target', 'fingerprint' => 'offer-above-target',
            'trip_type' => 'one_way', 'origin_iata' => 'BSB', 'destination_iata' => 'DUB',
            'departure_at' => '2027-01-10T12:00:00Z', 'stops' => 1, 'last_seen_at' => now(),
        ]);
        $aboveTarget = FlightSearchResult::create(['flight_search_id' => $withinTarget->flight_search_id, 'flight_itinerary_id' => $aboveTargetItinerary->id, 'last_seen_at' => now()]);
        $this->observe($aboveTarget, $run, 5500);

        $this->actingAs($user)->withHeader('X-Inertia', 'true')->get('/flights')
            ->assertOk()
            ->assertJsonPath('props.results.total', 1);
        $this->actingAs($user)->withHeader('X-Inertia', 'true')->get('/flights?show_above_target=1')
            ->assertOk()
            ->assertJsonPath('props.results.total', 2);
    }

    public function test_digest_omits_offers_above_each_search_target(): void
    {
        [$user, $withinTarget] = $this->createResult();
        $withinTarget->search->update(['target_price_brl' => 4500]);
        $run = MonitoringRun::create(['origin' => 'test', 'slot' => 'target-digest', 'started_at' => now(), 'completed_at' => now(), 'status' => 'completed', 'provider' => 'ignav']);
        $this->observe($withinTarget, $run, 4400);
        $aboveTargetItinerary = FlightItinerary::create([
            'provider' => 'ignav', 'provider_itinerary_id' => 'offer-digest-above-target', 'fingerprint' => 'offer-digest-above-target',
            'trip_type' => 'one_way', 'origin_iata' => 'BSB', 'destination_iata' => 'DUB',
            'departure_at' => '2027-01-10T12:00:00Z', 'stops' => 1, 'last_seen_at' => now(),
        ]);
        $aboveTarget = FlightSearchResult::create(['flight_search_id' => $withinTarget->flight_search_id, 'flight_itinerary_id' => $aboveTargetItinerary->id, 'last_seen_at' => now()]);
        $this->observe($aboveTarget, $run, 5500);
        config()->set('flights.telegram.token', 'test-token');
        config()->set('flights.telegram.chat_id', 'test-chat');
        Http::fake();

        app(TelegramNotifier::class)->sendDigest($run);

        Http::assertSent(function (ClientRequest $request) {
            $text = (string) $request->data()['text'];

            return str_contains($text, '4.400,00') && ! str_contains($text, '5.500,00');
        });
    }

    public function test_priority_searches_are_planned_before_economic_searches(): void
    {
        [$user] = $this->createResult();
        $economic = $user->searches()->first();
        $economic->update(['collection_strategy' => 'economic']);
        $priority = $user->searches()->create(['name' => 'Prioridade', 'destination_iata' => 'LIS', 'trip_type' => 'one_way', 'date_mode' => 'exact_dates', 'departure_date' => '2027-02-10', 'passengers' => 1, 'collection_strategy' => 'priority']);
        $priority->origins()->create(['origin_iata' => 'BSB']);

        $this->assertSame($priority->id, app(CollectionPlanner::class)->searches()->first()->id);
    }

    public function test_ignav_offer_search_records_a_budget_reservation_and_parses_a_real_shape(): void
    {
        [$user] = $this->createResult();
        $search = $user->searches()->first();
        $run = MonitoringRun::create(['origin' => 'scheduler', 'slot' => 'test-ignav', 'started_at' => now(), 'status' => 'running', 'provider' => 'ignav']);
        config()->set('flights.ignav.enabled', true);
        config()->set('flights.ignav.key', 'test-key');
        config()->set('flights.ignav.daily_limit', 2);
        config()->set('flights.ignav.remaining_free', 2);
        Http::fake(['*/fares/one-way' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/ignav/one-way.json')), true))]);

        $provider = app(IgnavFlightProvider::class);
        $provider->setMonitoringRun($run);
        $offers = $provider->search($search, 'BSB');

        $this->assertCount(1, $offers);
        $this->assertSame('anonymized-offer-id', $offers[0]->providerId);
        $this->assertDatabaseHas('api_budgets', ['provider' => 'ignav', 'requests_reserved' => 1, 'requests_consumed' => 1]);
        Http::assertSentCount(1);
    }

    public function test_interrupted_budget_reservations_are_reconciled_conservatively(): void
    {
        ApiBudget::create(['provider' => 'ignav', 'effective_date' => now()->toDateString(), 'configured_allowance' => 4]);
        $usage = ProviderApiUsage::create([
            'provider' => 'ignav', 'request_category' => 'fare_search', 'requested_at' => now()->subHour(),
            'success_status' => null, 'billable_assumed' => true, 'reserved_units' => 1, 'units_reconciled' => 0,
        ]);

        $this->assertSame(1, (new ApiUsageLimiter)->reconcileInterrupted());

        $this->assertDatabaseHas('provider_api_usages', ['id' => $usage->id, 'success_status' => false, 'units_reconciled' => 1]);
        $this->assertDatabaseHas('api_budgets', ['provider' => 'ignav', 'requests_consumed' => 1]);
    }

    /** @return array{User, FlightSearchResult} */
    private function createResult(): array
    {
        $user = User::create(['name' => 'Test owner', 'email' => 'owner-'.uniqid().'@example.test', 'password' => Hash::make('password')]);
        $search = $user->searches()->create([
            'name' => 'Brasília para Dublin', 'destination_iata' => 'DUB', 'trip_type' => 'one_way',
            'date_mode' => 'exact_dates', 'departure_date' => '2027-01-10', 'passengers' => 1,
        ]);
        $search->origins()->create(['origin_iata' => 'BSB']);
        $itinerary = FlightItinerary::create([
            'provider' => 'ignav', 'provider_itinerary_id' => 'offer-1', 'fingerprint' => 'test-offer-1',
            'trip_type' => 'one_way', 'origin_iata' => 'BSB', 'destination_iata' => 'DUB',
            'departure_at' => '2027-01-10T10:00:00Z', 'stops' => 0, 'last_seen_at' => now(),
            'booking_url' => 'https://example.test/reserva',
            'booking_options' => [['provider_name' => 'Fornecedor', 'url' => 'https://example.test/reserva', 'legs' => [0]]],
        ]);

        return [$user, FlightSearchResult::create(['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id, 'last_seen_at' => now()])];
    }

    private function observe(FlightSearchResult $result, MonitoringRun $run, float $price): void
    {
        FlightPriceObservation::create([
            'flight_search_result_id' => $result->id,
            'monitoring_run_id' => $run->id,
            'observed_at' => now(),
            'fetched_at' => now(),
            'total_price_original' => $price,
            'original_currency' => 'BRL',
            'total_price_brl' => $price,
            'is_confirmed' => true,
            'is_estimate' => false,
        ]);
    }
}
