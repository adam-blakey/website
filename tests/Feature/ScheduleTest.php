<?php

use App\Helpers\ScheduleRuns;
use Illuminate\Console\Scheduling\Schedule;

function finishScheduledRun(string $task, int $exitCode, string $output = ''): void
{
    $event = collect(app(Schedule::class)->events())->firstWhere('description', $task);
    file_put_contents($event->output, $output);
    $event->finish(app(), $exitCode);
}

it('runs every scheduled task as its own artisan process', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events)->not->toBeEmpty()
        ->each(fn ($event) => $event->command->toContain('artisan')->toContain($event->value->description));
});

it('records each scheduled run, keeping the latest few', function () {
    foreach (range(1, ScheduleRuns::KEPT) as $run) {
        finishScheduledRun('music:fetch', 0);
    }
    finishScheduledRun('music:fetch', 1, "Last.fm is down\n");

    $runs = ScheduleRuns::latestFirst('music:fetch');
    expect($runs)->toHaveCount(ScheduleRuns::KEPT)
        ->and($runs[0])->toMatchArray(['succeeded' => false, 'output' => 'Last.fm is down'])
        ->and($runs[1])->toMatchArray(['succeeded' => true, 'output' => null]);
});

it('records a run whose process died as failed', function () {
    finishScheduledRun('blog:generate-responsive-images', 255, 'PHP Fatal error:  Allowed memory size of 134217728 bytes exhausted');

    expect(ScheduleRuns::latestFirst('blog:generate-responsive-images')[0])
        ->toMatchArray(['succeeded' => false, 'output' => 'PHP Fatal error:  Allowed memory size of 134217728 bytes exhausted']);
});
