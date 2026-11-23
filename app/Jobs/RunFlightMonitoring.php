<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

final class RunFlightMonitoring implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 840;

    public function __construct(private string $provider, private string $digest) {}

    public function handle(): void
    {
        $exitCode = Artisan::call('flights:monitor', ['--provider' => $this->provider, '--digest' => $this->digest]);
        if ($exitCode !== 0) {
            throw new RuntimeException('A coleta enfileirada falhou.');
        }
    }
}
