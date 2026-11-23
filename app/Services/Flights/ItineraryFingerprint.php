<?php

namespace App\Services\Flights;

use App\Data\FlightOffer;

final class ItineraryFingerprint
{
    public function make(FlightOffer $offer): string
    {
        $segments = array_map(fn (array $segment) => [
            'from' => strtoupper((string) ($segment['departure_airport'] ?? $segment['origin'] ?? $segment['from'] ?? '')),
            'to' => strtoupper((string) ($segment['arrival_airport'] ?? $segment['destination'] ?? $segment['to'] ?? '')),
            'departure' => $segment['departure_time_utc'] ?? $segment['departure_at'] ?? null,
            'arrival' => $segment['arrival_time_utc'] ?? $segment['arrival_at'] ?? null,
            'carrier' => strtoupper((string) ($segment['marketing_carrier_code'] ?? $segment['airline_code'] ?? $segment['carrier_code'] ?? $segment['carrier'] ?? '')),
            'flight' => strtoupper((string) ($segment['flight_number'] ?? $segment['number'] ?? '')),
        ], $offer->segments);

        return hash('sha256', json_encode([
            'origin' => strtoupper($offer->origin),
            'destination' => strtoupper($offer->destination),
            'departure' => $offer->departureAt->format(DATE_ATOM),
            'arrival' => $offer->arrivalAt?->format(DATE_ATOM),
            'stops' => $offer->stops,
            'segments' => $segments,
        ], JSON_THROW_ON_ERROR));
    }
}
