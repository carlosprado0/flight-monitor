<?php

namespace App\Http\Controllers;

use App\Models\FlightSearch;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Http\Request;

final class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramNotifier $telegram)
    {
        $secret = config('flights.telegram.webhook_secret');
        abort_unless(is_string($secret) && $secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);
        $message = $request->input('message', []);
        abort_unless((string) ($message['chat']['id'] ?? '') === (string) config('flights.telegram.chat_id'), 403);
        $text = trim((string) ($message['text'] ?? ''));
        $parts = preg_split('/\s+/', $text, 2);
        $command = strtolower(explode('@', $parts[0] ?? '')[0]);
        $searches = FlightSearch::query()->whereNull('archived_at');
        $reply = match ($command) {
            '/status' => '✈️ <b>Flight Monitor</b>\nPesquisas ativas: <b>'.$searches->where('is_active', true)->count().'</b>.',
            '/pesquisas' => $this->searches($searches),
            '/pausar' => $this->toggle($parts[1] ?? '', false),
            '/retomar' => $this->toggle($parts[1] ?? '', true),
            default => 'Comandos: /status, /pesquisas, /pausar ID e /retomar ID.',
        };
        $telegram->reply($reply, (string) $message['chat']['id']);

        return response()->noContent();
    }

    private function searches($query): string
    {
        $items = $query->latest()->get(['id', 'name', 'is_active']);
        if ($items->isEmpty()) {
            return 'Nenhuma pesquisa disponível.';
        }

        return "✈️ <b>Pesquisas</b>\n".$items->map(fn ($s) => ($s->is_active ? '🟢' : '⏸').' <code>'.$s->id.'</code> — '.e($s->name))->join("\n");
    }

    private function toggle(string $id, bool $active): string
    {
        $search = FlightSearch::whereKey(trim($id))->whereNull('archived_at')->first();
        if (! $search) {
            return 'Pesquisa não encontrada. Use /pesquisas para copiar o ID.';
        }
        $search->update(['is_active' => $active]);

        return '<b>'.e($search->name).'</b> '.($active ? 'retomada.' : 'pausada.');
    }
}
