<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramNotifier;
use Illuminate\Console\Command;

final class TelegramTest extends Command
{
    protected $signature = 'telegram:test {--confirm : Confirma envio real}';

    protected $description = 'Send one explicit Telegram test message.';

    public function handle(TelegramNotifier $telegram): int
    {
        if (! $this->option('confirm')) {
            $this->warn('Nada enviado. Use --confirm.');

            return self::INVALID;
        }
        if (! $telegram->sendTest()) {
            $this->error('Falha ao enviar o teste do Telegram.');

            return self::FAILURE;
        }

        $this->info('Teste enviado.');

        return self::SUCCESS;
    }
}
