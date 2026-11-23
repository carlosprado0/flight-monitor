<?php

namespace Tests\Feature;

use Tests\TestCase;

final class FlightSearchRequestTest extends TestCase
{
    public function test_ignav_configuration_has_safe_types(): void
    {
        $this->assertIsBool(config('flights.ignav.enabled'));
        $this->assertIsInt(config('flights.ignav.daily_limit'));
        $this->assertIsInt(config('flights.price_detail_retention_days'));
    }
}
