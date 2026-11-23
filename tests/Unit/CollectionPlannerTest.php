<?php

namespace Tests\Unit;

use App\Models\FlightSearch;
use App\Models\FlightSearchOrigin;
use App\Services\Monitoring\CollectionPlanner;
use Tests\TestCase;

final class CollectionPlannerTest extends TestCase
{
    public function test_estimate_counts_origins_and_the_extra_month_calendar_lookup(): void
    {
        $search = new FlightSearch(['date_mode' => 'month']);
        $search->setRelation('origins', collect([new FlightSearchOrigin, new FlightSearchOrigin]));

        $this->assertSame(4, (new CollectionPlanner)->estimate($search));

        $search->date_mode = 'exact_dates';
        $this->assertSame(2, (new CollectionPlanner)->estimate($search));
    }
}
