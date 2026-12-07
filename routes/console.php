<?php

use App\Console\Commands\RunMutaraBookItLifecycle;
use Illuminate\Support\Facades\Schedule;

Schedule::command(RunMutaraBookItLifecycle::class)
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
