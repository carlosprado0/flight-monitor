<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

final class TelegramTest extends Command
{
    protected $signature = 'telegram:test {--confirm : Confirma envio real}';

    protected $description = 'Send one explicit Telegram test message.';

    public function handle(): int
    {
        if (! $this->option('confirm')) {
            $this->warn('Nada enviado. Use --confirm.');

            return self::INVALID;
        }$token = config('flights.telegram.token');
        $chat = config('flights.telegram.chat_id');
        if (! $token || ! $chat) {
            $this->error('Telegram não configurado.');

            return self::FAILURE;
        }try {
            Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", ['chat_id' => $chat, 'text' => "Flight Monitor — exemplo de resumo\nR$ 2.850,00 — BSB → DUB · 1 escala(s)\n\nDados de demonstração; uma coleta real exibirá apenas ofertas retornadas pela Ignav."])->throw();
        } catch (\Throwable) {
            $this->error('Falha ao enviar o teste do Telegram.');

            return self::FAILURE;
        }$this->info('Teste enviado.');

        return self::SUCCESS;
    }
}
