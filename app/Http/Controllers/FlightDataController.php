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
        ]);
        $itineraries = fn ($query) => $query
            ->when($filters['origin'] ?? null, fn ($builder, $origin) => $builder->where('origin_iata', strtoupper($origin)))
            ->when($filters['destination'] ?? null, fn ($builder, $destination) => $builder->where('destination_iata', strtoupper($destination)));
        $latestPrice = '(select total_price_brl from flight_price_observations where flight_search_result_id = flight_search_results.id order by fetched_at desc limit 1)';
        $results = FlightSearchResult::with(['itinerary', 'observations' => fn ($query) => $query->latest('fetched_at')->limit(1)])
            ->whereHas('search', fn ($query) => $query->where('user_id', $request->user()->id))
            ->whereHas('itinerary', $itineraries)
            ->when($filters['min_price'] ?? null, fn ($query, $price) => $query->whereRaw("{$latestPrice} >= ?", [$price]))
            ->when($filters['max_price'] ?? null, fn ($query, $price) => $query->whereRaw("{$latestPrice} <= ?", [$price]));

        return Inertia::render('Flights', [
            'results' => $results->latest('last_seen_at')->paginate(20)->withQueryString(),
            'filters' => [
                'origin' => strtoupper($filters['origin'] ?? ''),
                'destination' => strtoupper($filters['destination'] ?? ''),
                'min_price' => $filters['min_price'] ?? '',
                'max_price' => $filters['max_price'] ?? '',
            ],
        ]);
    }

    public function show(Request $request, FlightSearchResult $result)
    {
        abort_unless($result->search()->where('user_id', request()->user()->id)->exists(), 404);

        return Inertia::render('Flights/Show', [
            'result' => $result->load([
                'itinerary',
                'search.origins',
                'observations' => fn ($query) => $query->latest('fetched_at')->limit(30),
            ]),
            'bookingStatus' => $request->query('booking'),
        ]);
    }

    public function bookingLinks(FlightSearchResult $result, IgnavFlightProvider $provider)
    {
        abort_unless($result->search()->where('user_id', request()->user()->id)->exists(), 404);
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
        $itinerary->update([
            'booking_options' => $options,
            'booking_url' => $options[0]['url'],
        ]);

        return redirect()->route('flights.show', ['result' => $result, 'booking' => 'available']);
    }
}
