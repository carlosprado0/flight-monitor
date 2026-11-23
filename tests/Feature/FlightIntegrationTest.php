<?php

namespace Tests\Feature;

use App\Models\ApiBudget;
use App\Models\FlightItinerary;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Models\ProviderApiUsage;
use App\Models\User;
use App\Services\Budget\ApiUsageLimiter;
use App\Services\Flights\IgnavFlightProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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

    public function test_ignav_offer_search_records_a_budget_reservation_and_parses_a_real_shape(): void
    {
        [$user] = $this->createResult();
        $search = $user->searches()->first();
        $run = MonitoringRun::create(['origin' => 'scheduler', 'slot' => 'test-ignav', 'started_at' => now(), 'status' => 'running', 'provider' => 'ignav']);
        config()->set('flights.ignav.enabled', true);
        config()->set('flights.ignav.key', 'test-key');
        config()->set('flights.ignav.daily_limit', 2);
        config()->set('flights.ignav.remaining_free', 2);
        Http::fake(['*/fares/one-way' => Http::response([
            'origin' => 'BSB', 'destination' => 'DUB', 'itineraries' => [[
                'ignav_id' => 'offer-1',
                'price' => ['amount' => 500, 'currency' => 'USD', 'status' => 'verified'],
                'outbound' => ['duration_minutes' => 600, 'segments' => [[
                    'departure_time_utc' => '2027-01-10T10:00:00Z',
                    'arrival_time_utc' => '2027-01-10T20:00:00Z',
                ]]],
            ]],
        ])]);

        $provider = app(IgnavFlightProvider::class);
        $provider->setMonitoringRun($run);
        $offers = $provider->search($search, 'BSB');

        $this->assertCount(1, $offers);
        $this->assertSame('offer-1', $offers[0]->providerId);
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
}
