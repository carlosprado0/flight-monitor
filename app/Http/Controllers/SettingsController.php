<?php

namespace App\Http\Controllers;

use App\Services\Notifications\TelegramNotifier;
use Inertia\Inertia;

final class SettingsController extends Controller
{
    public function __invoke()
    {
        return Inertia::render('Settings', ['provider' => config('flights.provider'), 'timezone' => config('flights.timezone'), 'realRequestsEnabled' => config('flights.ignav.enabled'), 'configured' => filled(config('flights.ignav.key')), 'telegramConfigured' => filled(config('flights.telegram.token')) && filled(config('flights.telegram.chat_id')), 'backupLastSuccessAt' => config('flights.backup_last_success_at'), 'telegramTest' => request()->session()->get('telegram_test')]);
    }

    public function testTelegram(TelegramNotifier $telegram)
    {
        return redirect()->route('settings')->with('telegram_test', $telegram->sendTest() ? 'sent' : 'failed');
    }
}
