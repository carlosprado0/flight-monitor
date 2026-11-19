<?php

namespace App\Http\Controllers;

use App\Models\FlightPriceObservation;
use App\Models\FlightSearchResult;
use Inertia\Inertia;

final class FlightDataController extends Controller
{
    public function flights()
    {
        return Inertia::render('Flights', ['results' => FlightSearchResult::with(['itinerary', 'observations' => fn ($query) => $query->latest('fetched_at')->limit(1)])->whereHas('search', fn ($query) => $query->where('user_id', request()->user()->id))->latest('last_seen_at')->paginate(20)]);
    }

    public function history()
    {
        return Inertia::render('History', ['observations' => FlightPriceObservation::with('result.itinerary')->whereHas('result.search', fn ($query) => $query->where('user_id', request()->user()->id))->latest('fetched_at')->paginate(50)]);
    }
}
