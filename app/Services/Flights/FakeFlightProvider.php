<?php

namespace App\Services\Flights;

use App\Contracts\FlightProviderInterface;
use App\Data\FlightOffer;
use App\Models\FlightSearch;

final class FakeFlightProvider implements FlightProviderInterface
{
    public function search(FlightSearch $search, string $origin): array
    {
        $date = $search->departure_date?->toDateString() ?? $search->departure_month?->startOfMonth()->addDays(14)->toDateString() ?? now()->addMonth()->toDateString();

        return [new FlightOffer('fake-'.strtolower($origin).'-'.strtolower($search->destination_iata).'-'.$date, $origin, $search->destination_iata, new \DateTimeImmutable($date.' 09:30:00-03:00'), new \DateTimeImmutable($date.' 20:30:00+01:00'), '2850.00', 'BRL', 1, 540, [['from' => $origin, 'to' => 'LIS'], ['from' => 'LIS', 'to' => $search->destination_iata]], ['status' => 'unknown'], false, true, null, new \DateTimeImmutable('now'))];
    }

    public function bookingLink(string $providerId): ?string
    {
        return null;
    }
}
