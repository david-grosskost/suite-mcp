<?php

use App\Console\Commands\PruneData;
use Illuminate\Support\Facades\Schedule;

Schedule::command(PruneData::class)->hourlyAt(17)->withoutOverlapping();
