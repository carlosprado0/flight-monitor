<?php

namespace App\Services\Notifications;

use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Models\NotificationLog;
use App\Models\PriceAlert;
use Illuminate\Support\Facades\Http;

final class TelegramNotifier
{
    public function __construct(private TelegramMessageFormatter $formatter) {}

    public function sendPriceAlert(PriceAlert $alert, FlightItinerary $itinerary): void
    {
        $dedupe = "price-alert:{$alert->dedupe_key}";
        $log = NotificationLog::firstOrCreate(['dedupe_key' => $dedupe], ['alert_id' => $alert->id, 'channel' => 'telegram', 'message_kind' => 'price_alert', 'status' => 'pending', 'attempted_at' => now()]);
        if ($log->status === 'sent' || $log->attempt_count >= 3) {
            return;
        }

        $alert->loadMissing('observation.result');
        $log->increment('attempt_count');
        $log->update(['attempted_at' => now()]);
        if ($this->send($this->formatter->priceAlert($alert, $itinerary), $this->detailUrl($alert->observation?->result))) {
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error_summary' => null]);
            $alert->update(['status' => 'sent']);
        } else {
            $log->update(['status' => 'failed', 'error_summary' => 'Falha ao enviar alerta pelo Telegram.', 'next_retry_at' => now()->addMinutes(10)]);
            $alert->update(['status' => 'failed']);
        }
    }

    public function sendDigest(MonitoringRun $run): void
    {
        $dedupe = "daily-digest:{$run->id}";
        $log = NotificationLog::firstOrCreate(['dedupe_key' => $dedupe], ['monitoring_run_id' => $run->id, 'channel' => 'telegram', 'message_kind' => 'daily_digest', 'status' => 'pending', 'attempted_at' => now()]);
        if ($log->status === 'sent' || $log->attempt_count >= 3) {
            return;
        }

        $offers = FlightPriceObservation::with(['result.itinerary', 'result.search'])
            ->where('monitoring_run_id', $run->id)
            ->whereNotNull('total_price_brl')
            ->whereHas('result.search', fn ($query) => $query->whereIn('notification_preference', ['all', 'digest']))
            ->orderBy('total_price_brl')
            ->get()
            ->filter(fn (FlightPriceObservation $offer) => $offer->result->search->target_price_brl === null || $offer->total_price_brl <= $offer->result->search->target_price_brl)
            ->take(10)
            ->values();
        $text = $offers->isEmpty() ? $this->formatter->noOffers($run) : $this->formatter->digest($offers, $run);
        $log->increment('attempt_count');
        $log->update(['attempted_at' => now()]);
        if ($this->send($text, $this->detailUrl($offers->first()?->result))) {
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error_summary' => null]);
        } else {
            $log->update(['status' => 'failed', 'error_summary' => 'Falha ao enviar o resumo pelo Telegram.', 'next_retry_at' => now()->addMinutes(10)]);
        }
    }

    public function sendTest(): bool
    {
        return $this->send($this->formatter->test());
    }

    public function reply(string $text, string $chatId): bool
    {
        return $this->send($text, null, $chatId);
    }

    public function retryFailed(): int
    {
        $logs = NotificationLog::with(['alert.observation.result.itinerary', 'run'])->where('status', 'failed')->where('attempt_count', '<', 3)->where('next_retry_at', '<=', now())->get();
        foreach ($logs as $log) {
            if ($log->alert?->observation?->result?->itinerary) {
                $this->sendPriceAlert($log->alert, $log->alert->observation->result->itinerary);
            } elseif ($log->run) {
                $this->sendDigest($log->run);
            }
        }

        return $logs->count();
    }

    public function sendSearchPaused(FlightSearch $search, string $reason): void
    {
        $this->send($this->formatter->searchPaused($search, $reason));
    }

    private function send(string $text, ?string $detailUrl = null, ?string $chatIdOverride = null): bool
    {
        $token = config('flights.telegram.token');
        $chatId = $chatIdOverride ?? config('flights.telegram.chat_id');
        if (! $token || ! $chatId) {
            return false;
        }

        try {
            $payload = [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ];
            if ($detailUrl !== null) {
                $payload['reply_markup'] = ['inline_keyboard' => [[['text' => 'Ver detalhes do voo', 'url' => $detailUrl]]]];
            }
            Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", $payload)->throw();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function detailUrl(?FlightSearchResult $result): ?string
    {
        if (! $result || ! config('app.url')) {
            return null;
        }

        return rtrim((string) config('app.url'), '/').'/shared/flights/'.$result->ensureShareToken();
    }
}
