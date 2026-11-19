<?php

namespace App\Services\Notifications;

use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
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
        if ($log->status === 'sent') {
            return;
        }

        if ($this->send($this->formatter->priceAlert($alert, $itinerary))) {
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error_summary' => null]);
            $alert->update(['status' => 'sent']);
        } else {
            $log->update(['status' => 'failed', 'error_summary' => 'Falha ao enviar alerta pelo Telegram.']);
            $alert->update(['status' => 'failed']);
        }
    }

    public function sendDigest(MonitoringRun $run): void
    {
        $dedupe = "daily-digest:{$run->id}";
        $log = NotificationLog::firstOrCreate(['dedupe_key' => $dedupe], ['monitoring_run_id' => $run->id, 'channel' => 'telegram', 'message_kind' => 'daily_digest', 'status' => 'pending', 'attempted_at' => now()]);
        if ($log->status === 'sent') {
            return;
        }

        $offers = FlightPriceObservation::with('result.itinerary')->where('monitoring_run_id', $run->id)->whereNotNull('total_price_brl')->orderBy('total_price_brl')->limit(10)->get();
        $text = $offers->isEmpty() ? $this->formatter->noOffers($run) : $this->formatter->digest($offers, $run);
        if ($this->send($text)) {
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error_summary' => null]);
        } else {
            $log->update(['status' => 'failed', 'error_summary' => 'Falha ao enviar o resumo pelo Telegram.']);
        }
    }

    public function sendTest(): bool
    {
        return $this->send($this->formatter->test());
    }

    private function send(string $text): bool
    {
        $token = config('flights.telegram.token');
        $chatId = config('flights.telegram.chat_id');
        if (! $token || ! $chatId) {
            return false;
        }

        try {
            Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ])->throw();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
