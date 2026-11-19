<?php

namespace Tests\Unit;

use App\Services\Budget\ApiUsageLimiter;
use Tests\TestCase;

final class ApiUsageLimiterTest extends TestCase
{
    public function test_disabled_real_provider_fails_closed(): void
    {
        config()->set('flights.ignav.enabled', false);
        $this->expectException(\RuntimeException::class);
        (new ApiUsageLimiter)->reserve();
    }
}
