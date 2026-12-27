<?php

use App\Helpers\ScheduleRuns;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Stringable;

$recorded = fn (string $command) => Schedule::command($command, ['--no-ansi'])
    ->name($command)
    ->onSuccess(fn () => ScheduleRuns::record($command, true, ''))
    ->onFailureWithOutput(fn (Stringable $output) => ScheduleRuns::record($command, false, $output->trim()));

$recorded('queue:work --stop-when-empty --tries=3 --backoff=60')->everyMinute();
$recorded('music:fetch')->everyMinute();
$recorded('programming-time:fetch')->everyMinute();

$recorded('blog:import-wordpress')->hourly();
$recorded('blog:generate-responsive-images')->hourly();
$recorded('concerts:import')->hourly();

$recorded('music:clear-old')->hourly();
$recorded('cloudflare:reload')->daily();
