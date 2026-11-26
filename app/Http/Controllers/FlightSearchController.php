<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightSearchRequest;
use App\Models\FlightSearch;
use Inertia\Inertia;

final class FlightSearchController extends Controller
{
    public function index()
    {
        $archived = request()->boolean('archived');

        $searches = request()->user()->searches()->with('origins')
            ->select('flight_searches.*')
            ->selectRaw('(select min((select total_price_brl from flight_price_observations where flight_search_result_id = flight_search_results.id order by fetched_at desc, id desc limit 1)) from flight_search_results where flight_search_results.flight_search_id = flight_searches.id) as best_current_price_brl')
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->latest()->paginate(15)->withQueryString();

        return Inertia::render('Searches/Index', ['searches' => $searches, 'archived' => $archived]);
    }

    public function create()
    {
        return Inertia::render('Searches/Form', ['search' => null]);
    }

    public function store(FlightSearchRequest $request)
    {
        $data = $request->validated();
        $origins = $data['origins'];
        unset($data['origins']);
        $search = $request->user()->searches()->create(array_merge($data, ['destination_iata' => strtoupper($data['destination_iata'])]));
        $search->origins()->createMany(array_map(fn ($iata) => ['origin_iata' => strtoupper($iata)], $origins));

        return redirect()->route('searches.show', $search);
    }

    public function show(FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);

        return Inertia::render('Searches/Show', [
            'search' => $flightSearch->load([
                'origins',
                'results.itinerary',
                'results.observations' => fn ($query) => $query->latest('fetched_at')->limit(10),
            ]),
        ]);
    }

    public function edit(FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);

        return Inertia::render('Searches/Form', ['search' => $flightSearch->load('origins')]);
    }

    public function update(FlightSearchRequest $request, FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);
        $data = $request->validated();
        $origins = $data['origins'];
        unset($data['origins']);
        $flightSearch->update($data);
        $flightSearch->origins()->delete();
        $flightSearch->origins()->createMany(array_map(fn ($iata) => ['origin_iata' => strtoupper($iata)], $origins));

        return redirect()->route('searches.show', $flightSearch);
    }

    public function destroy(FlightSearch $flightSearch)
    {
        return $this->archive($flightSearch);
    }

    public function archive(FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);
        $flightSearch->update(['archived_at' => now(), 'is_active' => false]);

        return redirect()->route('searches.index');
    }

    public function toggle(FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);
        $flightSearch->update(['is_active' => ! $flightSearch->is_active]);

        return back();
    }

    public function restore(FlightSearch $flightSearch)
    {
        $this->owned($flightSearch);
        $data = request()->validate(['is_active' => ['sometimes', 'boolean']]);
        $flightSearch->update(['archived_at' => null, 'is_active' => $data['is_active'] ?? true]);

        return redirect()->route('searches.index');
    }

    private function owned(FlightSearch $search): void
    {
        abort_unless(request()->user()->searches()->whereKey($search)->exists(), 403);
    }
}
