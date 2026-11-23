<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramNotifier;
use Illuminate\Console\Command;

final class RetryTelegramNotifications extends Command
{
    protected $signature = 'telegram:retry-failed';

    protected $description = 'Tenta novamente notificações Telegram que falharam, sem duplicar entregas';

    public function handle(TelegramNotifier $telegram): int
    {
        $this->info('Notificações reenviadas: '.$telegram->retryFailed().'.');

        return self::SUCCESS;
    }
}
