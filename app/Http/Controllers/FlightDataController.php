<?php

namespace App\Http\Controllers;

use App\Models\FlightSearchResult;
use App\Services\Flights\IgnavFlightProvider;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class FlightDataController extends Controller
{
    public function flights(Request $request)
    {
        $filters = $request->validate([
            'origin' => ['nullable', 'regex:/^[A-Za-z]{3}$/'],
            'destination' => ['nullable', 'regex:/^[A-Za-z]{3}$/'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'gte:min_price'],
            'max_stops' => ['nullable', 'integer', 'min:0', 'max:4'],
            'airline' => ['nullable', 'string', 'max:10'],
            'departure_from' => ['nullable', 'date_format:H:i'],
            'departure_to' => ['nullable', 'date_format:H:i', 'after:departure_from'],
        ]);
        $itineraries = fn ($query) => $query
            ->when($filters['origin'] ?? null, fn ($builder, $origin) => $builder->where('origin_iata', strtoupper($origin)))
            ->when($filters['destination'] ?? null, fn ($builder, $destination) => $builder->where('destination_iata', strtoupper($destination)));
        $latestPrice = '(select total_price_brl from flight_price_observations where flight_search_result_id = flight_search_results.id order by fetched_at desc limit 1)';
        $results = FlightSearchResult::with(['itinerary', 'observations' => fn ($query) => $query->latest('fetched_at')->limit(1)])
            ->whereHas('search', fn ($query) => $query->where('user_id', $request->user()->id))
            ->whereHas('itinerary', $itineraries)
            ->when($filters['min_price'] ?? null, fn ($query, $price) => $query->whereRaw("{$latestPrice} >= ?", [$price]))
            ->when($filters['max_price'] ?? null, fn ($query, $price) => $query->whereRaw("{$latestPrice} <= ?", [$price]))
            ->when(isset($filters['max_stops']), fn ($query) => $query->whereHas('itinerary', fn ($builder) => $builder->where('stops', '<=', $filters['max_stops'])))
            ->when($filters['airline'] ?? null, fn ($query, $airline) => $query->whereHas('itinerary', fn ($builder) => $builder->whereJsonContains('airline_codes', strtoupper($airline))))
            ->when($filters['departure_from'] ?? null, fn ($query, $time) => $query->whereHas('itinerary', fn ($builder) => $builder->whereTime('departure_at', '>=', $time)))
            ->when($filters['departure_to'] ?? null, fn ($query, $time) => $query->whereHas('itinerary', fn ($builder) => $builder->whereTime('departure_at', '<=', $time)));

        return Inertia::render('Flights', [
            'results' => $results->latest('last_seen_at')->paginate(20)->withQueryString(),
            'filters' => [
                'origin' => strtoupper($filters['origin'] ?? ''),
                'destination' => strtoupper($filters['destination'] ?? ''),
                'min_price' => $filters['min_price'] ?? '',
                'max_price' => $filters['max_price'] ?? '',
                'max_stops' => $filters['max_stops'] ?? '',
                'airline' => strtoupper($filters['airline'] ?? ''),
                'departure_from' => $filters['departure_from'] ?? '',
                'departure_to' => $filters['departure_to'] ?? '',
            ],
        ]);
    }

    public function show(Request $request, FlightSearchResult $result)
    {
        $this->owned($result);

        return Inertia::render('Flights/Show', [
            'result' => $this->details($result),
            'bookingStatus' => $request->query('booking'),
            'publicView' => false,
        ]);
    }

    public function shared(string $token)
    {
        $result = FlightSearchResult::where('share_token', $token)->firstOrFail();

        return Inertia::render('Flights/Show', [
            'result' => $this->details($result),
            'bookingStatus' => null,
            'publicView' => true,
        ]);
    }

    public function bookingLinks(FlightSearchResult $result, IgnavFlightProvider $provider)
    {
        $this->owned($result);
        $itinerary = $result->itinerary;
        if ($itinerary->provider !== 'ignav' || ! $itinerary->provider_itinerary_id) {
            return redirect()->route('flights.show', ['result' => $result, 'booking' => 'unavailable']);
        }

        try {
            $options = $provider->bookingOptions($itinerary->provider_itinerary_id);
        } catch (\Throwable) {
            return redirect()->route('flights.show', ['result' => $result, 'booking' => 'unavailable']);
        }
        if ($options === []) {
            return redirect()->route('flights.show', ['result' => $result, 'booking' => 'unavailable']);
        }
        $preferred = strtolower((string) $result->search->preferred_booking_provider);
        if ($preferred !== '') {
            usort($options, fn (array $a, array $b) => (int) str_contains(strtolower($b['provider_name']), $preferred) <=> (int) str_contains(strtolower($a['provider_name']), $preferred));
        }
        $itinerary->update([
            'booking_options' => $options,
            'booking_url' => $options[0]['url'],
        ]);

        return redirect()->route('flights.show', ['result' => $result, 'booking' => 'available']);
    }

    public function share(FlightSearchResult $result)
    {
        $this->owned($result);
        $result->ensureShareToken();

        return redirect()->route('flights.show', ['result' => $result, 'share' => 'available']);
    }

    public function revokeShare(FlightSearchResult $result)
    {
        $this->owned($result);
        $result->forceFill(['share_token' => null])->save();

        return redirect()->route('flights.show', ['result' => $result, 'share' => 'revoked']);
    }

    private function details(FlightSearchResult $result): FlightSearchResult
    {
        $result->load([
            'itinerary',
            'search.origins',
            'observations' => fn ($query) => $query->latest('fetched_at')->limit(30),
        ]);
        $prices = $result->observations()->whereNotNull('total_price_brl');
        $first = (clone $prices)->oldest('fetched_at')->first();
        $latest = (clone $prices)->latest('fetched_at')->first();
        $lowest = (clone $prices)->min('total_price_brl');
        $result->setAttribute('price_stats', [
            'lowest_brl' => $lowest,
            'latest_brl' => $latest?->total_price_brl,
            'variation_from_first_pct' => $first?->total_price_brl > 0 && $latest ? round((($latest->total_price_brl - $first->total_price_brl) / $first->total_price_brl) * 100, 1) : null,
        ]);

        return $result;
    }

    private function owned(FlightSearchResult $result): void
    {
        abort_unless($result->search()->where('user_id', request()->user()->id)->exists(), 404);
    }
}
