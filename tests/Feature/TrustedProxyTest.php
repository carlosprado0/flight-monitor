<?php

namespace Tests\Feature;

use Tests\TestCase;

final class TrustedProxyTest extends TestCase
{
    public function test_laravel_recognizes_https_behind_a_trusted_proxy(): void
    {
        $this->withServerVariables([
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->get('/login')->assertOk();

        $this->assertSame('https', request()->getScheme());
    }
}
