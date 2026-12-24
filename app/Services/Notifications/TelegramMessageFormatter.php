<?php

namespace App\Services\Notifications;

use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\MonitoringRun;
use App\Models\PriceAlert;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class TelegramMessageFormatter
{
    private const TIMEZONE = 'America/Sao_Paulo';

    public function digest(Collection $offers, MonitoringRun $run): string
    {
        $header = "✈️ <b>Flight Monitor</b>\n<b>Resumo de ofertas</b>\nTarifas encontradas na última coleta:";
        $footer = $this->footer($run->completed_at ?? $run->started_at);
        $lines = [];
        foreach ($offers as $offer) {
            $line = $this->offer($offer);
            if (mb_strlen($header."\n\n".implode("\n\n", [...$lines, $line]).$footer) > 3900) {
                break;
            }
            $lines[] = $line;
        }

        return $header."\n\n".implode("\n\n", $lines).$footer;
    }

    public function noOffers(MonitoringRun $run): string
    {
        return "✈️ <b>Flight Monitor</b>\n<b>Coleta concluída</b>\n\nNenhuma oferta elegível para o seu preço-alvo foi encontrada nesta coleta.".$this->footer($run->completed_at ?? $run->started_at, 'Nenhum alerta foi enviado.');
    }

    public function priceAlert(PriceAlert $alert, FlightItinerary $itinerary): string
    {
        $title = match ($alert->alert_type) {
            'target' => '🎯 <b>Preço-alvo atingido</b>',
            'historical_low' => '🏆 <b>Novo menor preço histórico</b>',
            'itinerary_change' => '🔁 <b>Itinerário atualizado</b>',
            default => '📉 <b>Queda de preço detectada</b>',
        };
        $text = "✈️ <b>Flight Monitor</b>\n{$title}\n\n<b>".$this->money($alert->current_price_brl)."</b>\n".$this->route($itinerary);
        $comparison = $this->comparison($alert->previous_price_brl, $alert->current_price_brl);
        if ($comparison !== null) {
            $text .= "\n\n{$comparison}";
        }
        $meta = $alert->threshold_metadata ?? [];
        if (isset($meta['historical_low'])) {
            $text .= "\nMenor histórico: <b>".$this->money($meta['historical_low']).'</b>';
        }
        if (isset($meta['recent_average'])) {
            $text .= "\nMédia recente: ".$this->money($meta['recent_average']);
        }
        if (isset($meta['days_until_departure'])) {
            $text .= "\nViagem em: ".(int) $meta['days_until_departure'].' dia(s)';
        }
        if ($link = $this->bookingLink($itinerary->booking_url)) {
            $text .= "\n\n{$link}";
        }

        return $text.$this->footer($alert->created_at, 'Oferta sujeita a disponibilidade.');
    }

    public function test(): string
    {
        $run = new MonitoringRun(['started_at' => now()]);

        return "✈️ <b>Flight Monitor</b>\n<b>🧪 Teste de integração</b>\n\nEsta é uma <b>simulação</b> de mensagem. Nenhuma oferta real foi consultada ou monitorada.".$this->footer($run->started_at, 'Mensagem de teste do Telegram.');
    }

    public function searchPaused(FlightSearch $search, string $reason): string
    {
        return "✈️ <b>Flight Monitor</b>\n⚠️ <b>Pesquisa pausada</b>\n\n<b>{$this->escape($search->name)}</b> foi pausada após {$search->consecutive_failures} falhas consecutivas.\nMotivo: {$this->escape(str($reason)->limit(180))}\n\nReative-a pela área de pesquisas após revisar a rota.";
    }

    private function offer(FlightPriceObservation $offer): string
    {
        $itinerary = $offer->result->itinerary;
        $text = '<b>'.$this->money($offer->total_price_brl)."</b>\n".$this->route($itinerary);
        if ($link = $this->bookingLink($itinerary->booking_url)) {
            $text .= "\n{$link}";
        }

        return $text;
    }

    private function route(FlightItinerary $itinerary): string
    {
        $stops = (int) $itinerary->stops;

        return $this->escape($itinerary->origin_iata).' → '.$this->escape($itinerary->destination_iata)."\n".($stops === 0 ? 'Voo direto' : $stops.' '.($stops === 1 ? 'escala' : 'escalas'));
    }

    private function comparison(mixed $previous, mixed $current): ?string
    {
        if (! is_numeric($previous) || ! is_numeric($current) || (float) $previous <= (float) $current || (float) $previous <= 0) {
            return null;
        }
        $saving = (float) $previous - (float) $current;
        $percent = $saving / (float) $previous * 100;

        return 'Antes: '.$this->money($previous)."\nEconomia: <b>".$this->money($saving).' ('.number_format($percent, 1, ',', '.').'%)</b>';
    }

    private function footer(mixed $collectedAt, ?string $note = null): string
    {
        $time = $collectedAt instanceof CarbonInterface ? $collectedAt : now();
        $time = $time->copy()->setTimezone(self::TIMEZONE);
        $hours = collect(config('flights.monitor_hours', [0, 6, 12, 18]))->map(fn ($hour) => (int) $hour)->sort()->values();
        $next = $hours
            ->map(fn (int $hour) => $time->copy()->startOfDay()->setTime($hour, 0))
            ->first(fn (CarbonInterface $scheduledAt) => $scheduledAt->greaterThan($time));
        if ($next === null) {
            $next = $time->copy()->addDay()->startOfDay()->setTime($hours->first(), 0);
        }

        return "\n\n<i>Coletado em {$time->format('d/m/Y, H:i')} (".self::TIMEZONE.")</i>\nPróximo monitoramento: <b>{$next->format('H')}h</b>".($note ? "\n<i>{$this->escape($note)}</i>" : '');
    }

    private function bookingLink(mixed $url): ?string
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return null;
        }

        return '<a href="'.$this->escape($url).'">Consultar oferta</a>';
    }

    private function money(mixed $value): string
    {
        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }

    private function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
