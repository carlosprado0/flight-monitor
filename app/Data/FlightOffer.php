<?php

namespace App\Data;

final readonly class FlightOffer
{
    public function __construct(public string $providerId, public string $origin, public string $destination, public \DateTimeImmutable $departureAt, public ?\DateTimeImmutable $arrivalAt, public string $price, public string $currency, public int $stops = 0, public ?int $durationMinutes = null, public array $segments = [], public array $baggage = ['status' => 'unknown'], public bool $estimate = true, public bool $confirmed = false, public ?string $bookingUrl = null, public ?\DateTimeImmutable $observedAt = null) {}
}
