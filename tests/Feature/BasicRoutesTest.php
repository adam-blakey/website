<?php

use Illuminate\Support\Facades\View;

it('returns a successful response for home page', function () {
    $response = $this->get('/');
    $response->assertStatus(200);
});

it('redirects from welcome to home page', function () {
    $response = $this->get('/welcome');
    $response->assertRedirect('/');
});

it('returns a successful response for about page', function () {
    $response = $this->get('/about');
    $response->assertStatus(200);
});

it('lists publications including the phd thesis on the about page', function () {
    $this->get('/about')
        ->assertSee('Publications')
        ->assertSee('PhD thesis')
        ->assertSee('https://eprints.nottingham.ac.uk/79788')
        ->assertSee('DOI: ', false)
        ->assertSee('10.1371/journal.pcbi.1013965')
        ->assertDontSee('Pedro Mendes');
});

it('returns a successful response for timeline page', function () {
    $response = $this->get('/about/timeline');
    $response->assertStatus(200);
});

it('returns a successful response for awards page', function () {
    $response = $this->get('/about/awards');
    $response->assertStatus(200);
});

it('returns a successful response for qualifications page', function () {
    $response = $this->get('/about/qualifications');
    $response->assertStatus(200);
});

it('returns a successful response for talks page', function () {
    $response = $this->get('/about/talks');
    $response->assertStatus(200);
});

it('returns a successful response for interests page', function () {
    $response = $this->get('/interests');
    $response->assertStatus(200);
});

it('returns a successful response for music interests page', function () {
    $response = $this->get('/interests/music');
    $response->assertStatus(200);
});

it('returns a successful response for scouts interests page', function () {
    $response = $this->get('/interests/scouts');
    $response->assertStatus(200);
});

it('returns a successful response for software interests page', function () {
    $response = $this->get('/interests/software');
    $response->assertStatus(200);
});

it('returns a successful response for now page', function () {
    $response = $this->get('/now');
    $response->assertStatus(200);
});

it('estimates breaths, heartbeats and orbit distance from the time of day on the now page', function () {
    $this->travelTo(today()->setTime(1, 0));
    $this->get('/now')
        ->assertSee('900 breaths taken today')
        ->assertSee('4,200 heartbeats today')
        ->assertSee('107,208 km travelled around the Sun today');
});

it('shows programming time fetched in the last two minutes as updated just now', function () {
    \App\Models\ProgrammingTime::create(['time_text' => '1 hr', 'total_seconds' => 3600, 'fetched_at' => now()->subSeconds(54)]);
    $this->get('/now')->assertSee('Updated just now');

    $this->travel(5)->minutes();
    $this->get('/now')->assertSee('Updated 5 minutes ago');
});

it('links the version to its release', function () {
    View::share('layoutTaggedVersion', '1.4.0');
    $this->get('/')->assertSee('href="https://github.com/adam-blakey/website/releases/tag/v1.4.0"', false);
});

it('links a staging version to its pull request', function () {
    View::share('layoutTaggedVersion', '1.4.0-2-gabc1234+pr62');
    $this->get('/')->assertSee('href="https://github.com/adam-blakey/website/pull/62"', false);
});

it('includes the goatcounter script only when a code is configured', function () {
    $this->get('/')->assertDontSee('gc.zgo.at', false);

    config(['services.goatcounter.code' => 'adam-blakey']);

    $this->get('/')
        ->assertSee('https://adam-blakey.goatcounter.com/count', false)
        ->assertSee('href="https://adam-blakey.goatcounter.com"', false);
});

it('gives each page its own title', function (string $path, string $title) {
    $this->get($path)->assertSee("<title>{$title}</title>", false);
})->with([
    ['/', 'Adam Blakey'],
    ['/about/timeline', 'Timeline · Adam Blakey'],
    ['/about/awards', 'Awards &amp; Honours · Adam Blakey'],
    ['/interests/music', 'Music · Adam Blakey'],
    ['/blog', 'Blog · Adam Blakey'],
]);

it('puts upcoming concerts first on the music page', function () {
    $this->get('/interests/music')->assertSeeInOrder(['id="upcoming-concerts"', 'My musical background'], false);
});

it('links the page heading to the section it names', function (string $tab, string $path) {
    View::share('layoutActiveTab', $tab);
    $this->get($path)->assertSee('href="' . url($path) . '"><span class="font-mono font-medium text-keyword">##</span>', false);
})->with([
    ['blog', '/blog'],
    ['about', '/about'],
    ['editor', '/editor'],
]);

it('links the software page to the full timeline', function () {
    $main = str($this->get('/interests/software')->getContent())->between('<main', '</main>');

    expect((string) $main)->toContain('href="' . route('about.timeline') . '"');
});

it('puts the timeline before awards on the about page', function () {
    $this->get('/about')->assertSeeInOrder(['Recent-ish timeline', 'Latest award', 'Publications']);
});

it('signposts career, projects, talks, concerts, blog and contact from the home page', function () {
    $this->get('/')->assertSeeInOrder([
        'href="' . route('about.timeline') . '"',
        'href="' . route('interests.software') . '#projects"',
        'href="' . route('about.talks') . '"',
        'href="' . route('interests.music') . '#upcoming-concerts"',
        'href="' . route('blog.index') . '"',
        'href="' . route('contact') . '"',
    ], false);

    $this->get('/interests/software')->assertSee('id="projects"', false);
});
