<?php

use App\Models\Concert;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    DB::purge('sqlite');
    Artisan::call('migrate');
    Carbon::setTestNow('2026-10-30 12:00:00');
});

function blackwoodEventPage(string $date, string $times, string $venue = "St George\\'s Church"): string
{
    return <<<HTML
        <script type="application/ld+json" class="yoast-schema-graph">{"@context":"https://schema.org","@graph":[{"@type":"WebPage","datePublished":"2026-01-01T09:00:00+00:00"}]}</script>
        <div class="mec-single-event-date"><dl><dd><abbr class="mec-events-abbr"><span class="mec-start-date-label">Nov 21 2026</span></abbr></dd></dl></div>
        <div class="mec-single-event-time"><i class="mec-sl-clock "></i><h3 class="mec-time">Time</h3><dl><dd><abbr class="mec-events-abbr">{$times}</abbr></dd></dl></div>
        <script type="application/ld+json">{
            "@context": "http://schema.org",
            "@type": "Event",
            "startDate": "{$date}",
            "endDate": "{$date}",
            "location":
            {
                "@type": "Place",

                "name": "{$venue}",
                "address": "14 Church Ln, Ticknall, Derby DE73 7JU"
            }
        }</script>
        HTML;
}

function fakeConcertSources(string $blackwoodDate, string $blackwoodTimes, string $cirrusStart): void
{
    $mecEvent = fn (int $id, string $slug) => [
        'id' => $id,
        'slug' => $slug,
        'date' => '2026-01-01T09:00:00',
        'link' => "https://blackwoodclarinets.co.uk/events/{$slug}/",
        'title' => ['rendered' => 'Autumn &amp; Winter'],
        'content' => ['rendered' => '<p>We are very much looking forward to it.</p>'],
    ];

    Http::fake([
        'blackwoodclarinets.co.uk/wp-json/*' => Http::response([$mecEvent(1, 'autumn'), $mecEvent(2, 'spring')]),
        'blackwoodclarinets.co.uk/events/autumn/' => Http::response(blackwoodEventPage($blackwoodDate, $blackwoodTimes)),
        'blackwoodclarinets.co.uk/events/spring/' => Http::response(blackwoodEventPage('2026-04-01', '7:30 pm - 9:30 pm')),
        'cirrusquartet.uk/*' => Http::response(['events' => [[
            'id' => 7,
            'slug' => 'cirrus-live',
            'url' => 'https://cirrusquartet.uk/event/cirrus-live/',
            'title' => 'Cirrus Live',
            'description' => '<p>Quartets</p>',
            'start_date' => $cirrusStart,
            'end_date' => '2026-12-01 21:00:00',
            'timezone' => 'Europe/London',
            'image' => false,
            'venue' => ['venue' => 'The Studio', 'address' => '1 High Street', 'city' => 'Leeds', 'zip' => 'LS1 1AA'],
            'website' => '',
        ]]]),
    ]);
}

it('imports concerts at their scheduled time and skips past ones', function () {
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');

    Artisan::call('concerts:import');

    expect(Concert::pluck('external_id')->sort()->values()->all())->toBe(['blackwood_1', 'cirrus_7']);

    $blackwood = Concert::firstWhere('external_id', 'blackwood_1');
    expect($blackwood->start_datetime->format('Y-m-d H:i'))->toBe('2026-11-21 19:00')
        ->and($blackwood->end_datetime->format('H:i'))->toBe('22:00')
        ->and($blackwood->location)->toBe("St George's Church")
        ->and($blackwood->address)->toBe('14 Church Ln, Ticknall, Derby DE73 7JU')
        ->and($blackwood->name)->toBe('Autumn & Winter')
        ->and($blackwood->event_url)->toBe('https://blackwoodclarinets.co.uk/events/autumn/');

    $cirrus = Concert::firstWhere('external_id', 'cirrus_7');
    expect($cirrus->start_datetime->format('Y-m-d H:i'))->toBe('2026-12-01 19:00')
        ->and($cirrus->location)->toBe('The Studio, Leeds')
        ->and($cirrus->address)->toBe('1 High Street, Leeds, LS1 1AA')
        ->and($cirrus->ticket_url)->toBeNull()
        ->and($cirrus->event_url)->toBe('https://cirrusquartet.uk/event/cirrus-live/');
});

it('updates concerts that have been rescheduled', function () {
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');
    Artisan::call('concerts:import');

    Http::swap(new Illuminate\Http\Client\Factory);
    fakeConcertSources('2026-11-28', '6:30 pm - 9:00 pm', '2026-12-01 20:00:00');
    Artisan::call('concerts:import');

    expect(Concert::count())->toBe(2)
        ->and(Concert::firstWhere('external_id', 'blackwood_1')->start_datetime->format('Y-m-d H:i'))->toBe('2026-11-28 18:30')
        ->and(Concert::firstWhere('external_id', 'cirrus_7')->start_datetime->format('H:i'))->toBe('20:00');
});

it('removes upcoming concerts that a source no longer lists, keeping manual ones', function () {
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');
    Artisan::call('concerts:import');
    Concert::create(['name' => 'Solo recital', 'slug' => 'solo', 'start_datetime' => '2026-12-05 19:00:00', 'location' => 'Home', 'ensemble' => 'Blackwood Clarinets']);

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake([
        'blackwoodclarinets.co.uk/wp-json/*' => Http::response([[
            'id' => 2,
            'slug' => 'spring',
            'link' => 'https://blackwoodclarinets.co.uk/events/spring/',
            'title' => ['rendered' => 'Spring'],
            'content' => ['rendered' => ''],
        ]]),
        'blackwoodclarinets.co.uk/events/spring/' => Http::response(blackwoodEventPage('2026-04-01', '')),
        'cirrusquartet.uk/*' => Http::response(['events' => []]),
    ]);
    Artisan::call('concerts:import');

    expect(Concert::pluck('slug')->sort()->values()->all())->toBe(['cirrus-7-cirrus-live', 'solo']);
});

it('leaves concerts with local edits alone, even when the source drops them', function () {
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');
    Artisan::call('concerts:import');
    Concert::firstWhere('external_id', 'blackwood_1')->update(['name' => 'Edited name', 'keep_local_edits' => true]);
    Concert::firstWhere('external_id', 'cirrus_7')->update(['name' => 'Edited Cirrus', 'keep_local_edits' => true]);

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake([
        'blackwoodclarinets.co.uk/wp-json/*' => Http::response([[
            'id' => 1,
            'slug' => 'autumn',
            'link' => 'https://blackwoodclarinets.co.uk/events/autumn/',
            'title' => ['rendered' => 'Autumn'],
            'content' => ['rendered' => ''],
        ]]),
        'blackwoodclarinets.co.uk/events/autumn/' => Http::response(blackwoodEventPage('2026-11-28', '6:30 pm - 9:00 pm')),
        'cirrusquartet.uk/*' => Http::response(['events' => []]),
    ]);
    Artisan::call('concerts:import');

    expect(Concert::firstWhere('external_id', 'blackwood_1'))
        ->name->toBe('Edited name')
        ->start_datetime->format('Y-m-d H:i')->toBe('2026-11-21 19:00')
        ->and(Concert::firstWhere('external_id', 'cirrus_7')->name)->toBe('Edited Cirrus');
});

it('imports a concert whose source slug is already taken', function () {
    Concert::create(['name' => 'Autumn', 'slug' => 'autumn', 'start_datetime' => '2025-11-21 19:00:00', 'location' => 'Home', 'ensemble' => 'Blackwood Clarinets']);
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');

    Artisan::call('concerts:import');

    expect(Concert::firstWhere('external_id', 'blackwood_1')->slug)->toBe('blackwood-1-autumn');
});

it('clears all concerts', function () {
    fakeConcertSources('2026-11-21', '7:00 pm - 10:00 pm', '2026-12-01 19:00:00');
    Artisan::call('concerts:import');

    expect(Artisan::call('concerts:clear', ['--force' => true]))->toBe(0)
        ->and(Concert::count())->toBe(0);
});

it('shows the time as TBC when a Blackwood page gives no time', function () {
    fakeConcertSources('2026-11-21', '', '2026-12-01 19:00:00');

    Artisan::call('concerts:import');

    $blackwood = Concert::firstWhere('external_id', 'blackwood_1');
    expect($blackwood->start_datetime->format('Y-m-d H:i'))->toBe('2026-11-21 00:00')
        ->and($blackwood->end_datetime)->toBeNull()
        ->and($blackwood->formatted_time_range)->toBe('Time TBC');
});

it('looks past a blank Blackwood venue name', function (string $venue, string $content, string $location) {
    Http::fake([
        'blackwoodclarinets.co.uk/wp-json/*' => Http::response([[
            'id' => 1,
            'slug' => 'speakeasy',
            'link' => 'https://blackwoodclarinets.co.uk/events/speakeasy/',
            'title' => ['rendered' => 'Speakeasy'],
            'content' => ['rendered' => $content],
        ]]),
        'blackwoodclarinets.co.uk/events/speakeasy/' => Http::response(blackwoodEventPage('2026-11-21', '', $venue)),
        'cirrusquartet.uk/*' => Http::response(['events' => []]),
    ]);

    Artisan::call('concerts:import');

    expect(Concert::firstWhere('external_id', 'blackwood_1')->location)->toBe($location);
})->with([
    'empty' => ['', '<p>Venue to be confirmed</p>', 'TBA'],
    'whitespace' => [' ', '<p>Venue to be confirmed</p>', 'TBA'],
    'venue in the description' => ['', '<p>📍 <strong>Village Hall</strong></p>', 'Village Hall'],
]);

it('links concert cards to the event and the group, in 24-hour time', function () {
    $this->withoutVite();
    Concert::create([
        'name' => 'Winter Concert',
        'slug' => 'winter-concert',
        'start_datetime' => '2026-11-21 19:00:00',
        'end_datetime' => '2026-11-21 22:00:00',
        'location' => "St George's Church",
        'address' => '14 Church Ln, Ticknall, Derby DE73 7JU',
        'ensemble' => 'Blackwood Clarinets',
        'event_url' => 'https://blackwoodclarinets.co.uk/events/winter-concert/',
    ]);

    $this->get(route('interests.music'))
        ->assertOk()
        ->assertSee('href="https://blackwoodclarinets.co.uk/events/winter-concert/"', false)
        ->assertSee('href="https://blackwoodclarinets.co.uk"', false)
        ->assertSee(Concert::ENSEMBLES['Blackwood Clarinets']['icon'])
        ->assertSee('19:00 – 22:00')
        ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=St+George%27s+Church%2C+14+Church+Ln%2C+Ticknall%2C+Derby+DE73+7JU"', false)
        ->assertDontSee('View all concerts');

    expect($this->get('/')->assertOk()->getContent())->toMatch('/#upcoming-concerts"[^>]*>\s*View all concerts/');
});

it('drops imported links that are not web addresses', function () {
    Http::fake([
        'blackwoodclarinets.co.uk/wp-json/*' => Http::response([[
            'id' => 1,
            'slug' => 'autumn',
            'link' => 'https://blackwoodclarinets.co.uk/events/autumn/',
            'title' => ['rendered' => 'Autumn'],
            'content' => ['rendered' => '<a href="JavaScript:alert(1)">Buy tickets</a>'],
        ]]),
        'blackwoodclarinets.co.uk/events/autumn/' => Http::response(blackwoodEventPage('2026-11-21', '7:00 pm - 10:00 pm')),
        'cirrusquartet.uk/*' => Http::response(['events' => [[
            'id' => 7,
            'slug' => 'cirrus-live',
            'url' => 'javascript:alert(1)',
            'title' => 'Cirrus Live',
            'description' => '',
            'start_date' => '2026-12-01 19:00:00',
            'end_date' => '2026-12-01 21:00:00',
            'image' => false,
            'venue' => [],
            'website' => 'https://tickets.example/cirrus?a=1&b=2',
        ]]]),
    ]);

    Artisan::call('concerts:import');

    $blackwood = Concert::firstWhere('external_id', 'blackwood_1');
    $cirrus = Concert::firstWhere('external_id', 'cirrus_7');
    expect($blackwood->ticket_url)->toBeNull()
        ->and($blackwood->event_url)->toBe('https://blackwoodclarinets.co.uk/events/autumn/')
        ->and($cirrus->event_url)->toBeNull()
        ->and($cirrus->ticket_url)->toBe('https://tickets.example/cirrus?a=1&b=2');
});
