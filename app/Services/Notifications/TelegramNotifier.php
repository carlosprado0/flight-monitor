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
    public function sendPriceAlert(PriceAlert $alert, FlightItinerary $itinerary): void
    {
        $dedupe = "price-alert:{$alert->dedupe_key}";
        $log = NotificationLog::firstOrCreate(['dedupe_key' => $dedupe], ['alert_id' => $alert->id, 'channel' => 'telegram', 'message_kind' => 'price_alert', 'status' => 'pending', 'attempted_at' => now()]);
        if ($log->status === 'sent') {
            return;
        }
        $text = sprintf("Flight Monitor — alerta de preço\nR$ %s — %s → %s\n%s", number_format((float) $alert->current_price_brl, 2, ',', '.'), $itinerary->origin_iata, $itinerary->destination_iata, $alert->alert_type === 'target' ? 'Preço-alvo atingido.' : 'Queda de preço detectada.');
        try {
            Http::timeout(10)->post('https://api.telegram.org/bot'.config('flights.telegram.token').'/sendMessage', ['chat_id' => config('flights.telegram.chat_id'), 'text' => $text])->throw();
            $log->update(['status' => 'sent', 'sent_at' => now()]);
            $alert->update(['status' => 'sent']);
        } catch (\Throwable) {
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
        $lines = $offers->map(fn ($offer) => sprintf('R$ %s — %s → %s · %d escala(s)', number_format((float) $offer->total_price_brl, 2, ',', '.'), $offer->result->itinerary->origin_iata, $offer->result->itinerary->destination_iata, $offer->result->itinerary->stops));
        $text = $lines->isEmpty() ? 'Flight Monitor: nenhuma oferta confirmada nesta coleta.' : "Flight Monitor — melhores ofertas\n".$lines->implode("\n");

        try {
            Http::timeout(10)->post('https://api.telegram.org/bot'.config('flights.telegram.token').'/sendMessage', ['chat_id' => config('flights.telegram.chat_id'), 'text' => $text])->throw();
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error_summary' => null]);
        } catch (\Throwable) {
            $log->update(['status' => 'failed', 'error_summary' => 'Falha ao enviar o resumo pelo Telegram.']);
        }
    }
}
