<?php
use App\Console\Commands\CreateOwner; use App\Console\Commands\MonitorFlights; use App\Console\Commands\TelegramTest; use Illuminate\Support\Facades\Artisan;
Artisan::command('inspire', fn()=> $this->comment('Flight Monitor'))->purpose('Display an inspiring message');
