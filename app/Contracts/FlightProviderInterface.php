<?php

namespace App\Contracts;

use App\Data\FlightOffer;
use App\Models\FlightSearch;

interface FlightProviderInterface
{
    /** @return list<FlightOffer> */
    public function search(FlightSearch $search, string $origin): array;

    public function bookingLink(string $providerId): ?string;
}
