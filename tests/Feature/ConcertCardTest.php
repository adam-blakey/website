<?php

use App\Models\Concert;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    DB::purge('sqlite');
    Artisan::call('migrate');
});

function upcomingConcertAt(string $location): Concert
{
    return Concert::create([
        'name' => 'Blackwood Speakeasy',
        'slug' => 'blackwood-speakeasy',
        'start_datetime' => now()->addWeek(),
        'location' => $location,
        'address' => '1 High Street',
        'ensemble' => 'Blackwood Clarinets',
    ]);
}

it('leaves out the location line and map link when the location is blank', function (string $location) {
    expect(upcomingConcertAt($location)->map_url)->toBeNull();

    $this->get('/interests/music')
        ->assertOk()
        ->assertSee('Blackwood Speakeasy')
        ->assertDontSee('https://www.google.com/maps', false)
        ->assertDontSee('<p class="text-sm mt-1">', false);
})->with(['empty' => '', 'whitespace' => ' ']);

it('links the location to a map', function () {
    upcomingConcertAt('Hall');

    $this->get('/interests/music')
        ->assertSeeInOrder(['<p class="text-sm mt-1">', 'https://www.google.com/maps/search/?api=1&amp;query=Hall%2C+1+High+Street', 'Hall'], false);
});

it('shows an unannounced location without a map link', function () {
    upcomingConcertAt('TBA');

    $this->get('/interests/music')
        ->assertSee('TBA')
        ->assertDontSee('https://www.google.com/maps', false);
});
