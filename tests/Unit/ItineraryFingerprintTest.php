<?php

namespace Tests\Unit;

use App\Data\FlightOffer;
use App\Services\Flights\ItineraryFingerprint;
use DateTimeImmutable;
use Tests\TestCase;

final class ItineraryFingerprintTest extends TestCase
{
    public function test_it_is_stable_for_the_same_flight_even_when_provider_id_or_price_changes(): void
    {
        $first = $this->offer('first-id', '1000.00');
        $second = $this->offer('new-id', '900.00');

        $this->assertSame((new ItineraryFingerprint)->make($first), (new ItineraryFingerprint)->make($second));
    }

    public function test_it_changes_when_a_return_segment_changes(): void
    {
        $first = $this->offer('id', '1000.00');
        $changed = $this->offer('id', '1000.00', '2027-07-12T14:00:00Z');

        $this->assertNotSame((new ItineraryFingerprint)->make($first), (new ItineraryFingerprint)->make($changed));
    }

    private function offer(string $id, string $price, string $returnDeparture = '2027-07-12T12:00:00Z'): FlightOffer
    {
        return new FlightOffer($id, 'BSB', 'DUB', new DateTimeImmutable('2027-07-01T10:00:00Z'), new DateTimeImmutable('2027-07-01T20:00:00Z'), $price, 'BRL', 1, 600, [
            ['departure_airport' => 'BSB', 'arrival_airport' => 'LIS', 'departure_time_utc' => '2027-07-01T10:00:00Z', 'arrival_time_utc' => '2027-07-01T18:00:00Z', 'marketing_carrier_code' => 'TP', 'flight_number' => '58'],
            ['departure_airport' => 'LIS', 'arrival_airport' => 'DUB', 'departure_time_utc' => '2027-07-01T19:00:00Z', 'arrival_time_utc' => '2027-07-01T20:00:00Z', 'marketing_carrier_code' => 'TP', 'flight_number' => '1364'],
            ['departure_airport' => 'DUB', 'arrival_airport' => 'LIS', 'departure_time_utc' => $returnDeparture, 'arrival_time_utc' => '2027-07-12T16:00:00Z', 'marketing_carrier_code' => 'TP', 'flight_number' => '1365'],
        ]);
    }
}
