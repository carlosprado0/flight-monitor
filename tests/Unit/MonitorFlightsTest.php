<?php

namespace Tests\Unit;

use App\Console\Commands\MonitorFlights;
use ReflectionMethod;
use Tests\TestCase;

final class MonitorFlightsTest extends TestCase
{
    public function test_digest_hour_is_read_as_an_integer(): void
    {
        config()->set('flights.digest_time', '06:00');
        $method = new ReflectionMethod(MonitorFlights::class, 'digestHour');

        $this->assertSame(6, $method->invoke(new MonitorFlights));
    }
}
