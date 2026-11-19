<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', fn () => $this->comment('Flight Monitor'))->purpose('Display an inspiring message');
