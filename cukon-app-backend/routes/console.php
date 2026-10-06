<?php

use App\Jobs\ExpireSearchingOrder;
use App\Jobs\ReconcilePresenceJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ExpireSearchingOrder)->everyThirtySeconds()->withoutOverlapping();

Schedule::job(new ReconcilePresenceJob)->everyFiveMinutes()->withoutOverlapping();
