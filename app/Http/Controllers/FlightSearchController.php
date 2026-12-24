<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightSearchRequest;
use App\Models\FlightSearch;
use App\Models\ProviderApiUsage;
use App\Services\Budget\ApiUsageLimiter;
use App\Services\Monitoring\CollectionPlanner;
use Inertia\Inertia;

final class FlightSearchController extends Controller
{
    public function index(CollectionPlanner $planner, ApiUsageLimiter $limiter)
    {
        $archived = request()->boolean('archived');

        $searches = request()->user()->searches()->with('origins')
            ->select('flight_searches.*')
            ->selectRaw('(select min((select total_price_brl from flight_price_observations where flight_search_result_id = flight_search_results.id order by fetched_at desc, id desc limit 1)) from flight_search_results where flight_search_results.flight_search_id = flight_searches.id) as best_current_price_brl')
            ->selectRaw('(select min(total_price_brl) from flight_price_observations inner join flight_search_results on flight_search_results.id = flight_price_observations.flight_search_result_id where flight_search_results.flight_search_id = flight_searches.id) as lowest_price_brl')
            ->selectRaw('(select max(fetched_at) from flight_price_observations inner join flight_search_results on flight_search_results.id = flight_price_observations.flight_search_result_id where flight_search_results.flight_search_id = flight_searches.id) as last_collected_at')
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->latest()->paginate(15)->withQueryString();

        $plan = collect($planner->preview($limiter)['searches'])->keyBy('id');
        $usageToday = ProviderApiUsage::query()->whereDate('requested_at', today())->whereHas('search', fn ($query) => $query->where('user_id', request()->user()->id))->selectRaw('flight_search_id, sum(reserved_units) as requests')->groupBy('flight_search_id')->pluck('requests', 'flight_search_id');
        $searches->getCollection()->each(function (FlightSearch $search) use ($plan, $usageToday): void {
            $search->setAttribute('plan', $plan->get($search->id));
            $search->setAttribute('requests_today', (int) ($usageToday[$search->id] ?? 0));
        });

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

    public function bulk()
    {
        $data = request()->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['uuid'],
            'action' => ['required', 'in:pause,resume,archive'],
        ]);
        $searches = request()->user()->searches()->whereIn('id', $data['ids']);

        match ($data['action']) {
            'pause' => $searches->update(['is_active' => false]),
            'resume' => $searches->whereNull('archived_at')->update(['is_active' => true]),
            'archive' => $searches->update(['is_active' => false, 'archived_at' => now()]),
        };

        return back();
    }

    private function owned(FlightSearch $search): void
    {
        abort_unless(request()->user()->searches()->whereKey($search)->exists(), 403);
    }
}
