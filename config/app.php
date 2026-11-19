<?php

use Illuminate\Support\ServiceProvider;

return ['name' => env('APP_NAME', 'Flight Monitor'), 'env' => env('APP_ENV', 'production'), 'debug' => (bool) env('APP_DEBUG', false), 'url' => env('APP_URL'), 'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'), 'locale' => 'pt_BR', 'key' => env('APP_KEY'), 'cipher' => 'AES-256-CBC', 'providers' => ServiceProvider::defaultProviders()->toArray()];
