<?php

use App\Models\MusicNowPlaying;
use App\Services\MusicServices\SpotifyService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    DB::purge('sqlite');
    Artisan::call('migrate');
    Storage::fake('public');
    config([
        'music-services.spotify' => ['enabled' => true, 'client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'refresh', 'user_id' => 'adamspotify'],
        'music-services.lastfm' => ['enabled' => true, 'key' => 'key', 'username' => 'adamlastfm'],
        'music-services.listenbrainz.enabled' => false,
    ]);
});

function fakeMusicApis(array|int $spotifyNowPlaying): void
{
    Http::fake([
        'accounts.spotify.com/*' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
        'api.spotify.com/*' => is_int($spotifyNowPlaying) ? Http::response(null, $spotifyNowPlaying) : Http::response($spotifyNowPlaying),
        'ws.audioscrobbler.com/*' => Http::response(['recenttracks' => ['track' => [[
            'name' => 'Scrobbled Song',
            'artist' => ['#text' => 'Scrobbled Artist'],
            'album' => ['#text' => 'Scrobbled Album'],
            'url' => 'https://www.last.fm/music/x',
            'image' => [],
        ]]]]),
        'api.listenbrainz.org/*' => Http::response([]),
        '*' => Http::response('', 404),
    ]);
}

it('saves the spotify track alongside last.fm while spotify is playing', function () {
    fakeMusicApis([
        'is_playing' => true,
        'currently_playing_type' => 'track',
        'item' => [
            'name' => 'Spotify Song',
            'artists' => [
                ['name' => 'First Artist', 'external_urls' => ['spotify' => 'https://open.spotify.com/artist/1']],
                ['name' => 'Second Artist'],
            ],
            'album' => ['name' => 'Spotify Album', 'images' => [], 'external_urls' => ['spotify' => 'https://open.spotify.com/album/1']],
            'external_urls' => ['spotify' => 'https://open.spotify.com/track/1'],
        ],
    ]);

    expect(Artisan::call('music:fetch'))->toBe(0);

    expect(MusicNowPlaying::pluck('source')->sort()->values()->all())->toBe(['lastfm', 'spotify']);
    $track = MusicNowPlaying::where('source', 'spotify')->sole();
    expect($track->source)->toBe('spotify')
        ->and($track->artist_name)->toBe('First Artist, Second Artist')
        ->and($track->track_url)->toBe('https://open.spotify.com/track/1')
        ->and($track->artist_url)->toBe('https://open.spotify.com/artist/1')
        ->and($track->album_url)->toBe('https://open.spotify.com/album/1');
});

it('keeps showing the spotify track when another source later reports the same track', function (string $otherTrack, string $otherArtist) {
    MusicNowPlaying::create(['track_name' => 'Hey Jude - Remastered 2015', 'artist_name' => 'The Beatles, Billy Preston', 'artwork_url' => 'spotify.jpg', 'played_at' => now()->subHours(3), 'source' => 'spotify']);
    MusicNowPlaying::create(['track_name' => $otherTrack, 'artist_name' => $otherArtist, 'played_at' => now(), 'source' => 'listenbrainz']);

    $latest = MusicNowPlaying::getLatest();

    expect($latest->source)->toBe('spotify')
        ->and($latest->artwork_url)->toBe('spotify.jpg')
        ->and($latest->played_at->isAfter(now()->subMinute()))->toBeTrue();
})->with([
    'exact' => ['Hey Jude - Remastered 2015', 'The Beatles, Billy Preston'],
    'different formatting' => ['hey jude (remastered)', 'The Beatles feat. Billy Preston'],
    'primary artist only' => ['Hey Jude', 'the beatles'],
]);

it('shows the other source when it reports a different track to spotify', function (string $otherTrack, string $otherArtist) {
    MusicNowPlaying::create(['track_name' => 'Hey Jude', 'artist_name' => 'The Beatles', 'played_at' => now()->subMinutes(10), 'source' => 'spotify']);
    MusicNowPlaying::create(['track_name' => $otherTrack, 'artist_name' => $otherArtist, 'played_at' => now(), 'source' => 'listenbrainz']);

    expect(MusicNowPlaying::getLatest()->source)->toBe('listenbrainz');
})->with([
    'different track' => ['Let It Be', 'The Beatles'],
    'same title, different artist' => ['Hey Jude', 'Wilson Pickett'],
]);

it('keeps the matching spotify track when clearing old entries', function () {
    $spotify = MusicNowPlaying::create(['track_name' => 'Hey Jude', 'artist_name' => 'The Beatles', 'played_at' => now()->subHours(3), 'source' => 'spotify']);
    MusicNowPlaying::create(['track_name' => 'Hey Jude', 'artist_name' => 'The Beatles', 'played_at' => now()->subHours(3), 'source' => 'lastfm']);
    MusicNowPlaying::create(['track_name' => 'Hey Jude', 'artist_name' => 'The Beatles', 'played_at' => now()->subHours(2)->subMinute(), 'source' => 'lastfm']);

    Artisan::call('music:clear-old');

    expect(MusicNowPlaying::sole()->id)->toBe($spotify->id);
});

it('falls back to last.fm when spotify has nothing playing', function (array|int $spotifyNowPlaying) {
    fakeMusicApis($spotifyNowPlaying);

    expect(Artisan::call('music:fetch'))->toBe(0);

    expect(MusicNowPlaying::sole()->source)->toBe('lastfm');
})->with([
    'nothing playing' => 204,
    'paused' => [['is_playing' => false, 'currently_playing_type' => 'track', 'item' => ['name' => 'x']]],
    'podcast' => [['is_playing' => true, 'currently_playing_type' => 'episode', 'item' => null]],
    'spotify error' => 500,
]);

it('succeeds when no service has a track', function () {
    config(['music-services.lastfm.enabled' => false]);
    fakeMusicApis(204);

    expect(Artisan::call('music:fetch'))->toBe(0);

    expect(MusicNowPlaying::count())->toBe(0);
});

it('shows the spotify and last.fm profile links with or without a track', function () {
    $this->get('/now')
        ->assertSee('https://open.spotify.com/user/adamspotify', false)
        ->assertSee('https://www.last.fm/user/adamlastfm', false);

    MusicNowPlaying::create(['track_name' => 'Song', 'artist_name' => 'Artist', 'played_at' => now(), 'source' => 'spotify']);

    $this->get('/now')
        ->assertSee('Song')
        ->assertSee('https://open.spotify.com/user/adamspotify', false)
        ->assertSee('https://www.last.fm/user/adamlastfm', false);
});

it('uses the refresh token spotify sends back, until a new one is configured', function () {
    $sentRefreshTokens = [];
    Http::fake([
        'accounts.spotify.com/*' => function ($request) use (&$sentRefreshTokens) {
            $sentRefreshTokens[] = $request['refresh_token'];
            return Http::response(['access_token' => 'token', 'expires_in' => 3600, 'refresh_token' => 'rotated-' . count($sentRefreshTokens)]);
        },
        'api.spotify.com/*' => Http::response(null, 204),
        '*' => Http::response('', 404),
    ]);
    $fetchWithExpiredAccessToken = function () {
        Cache::forget('spotify.access_token');
        (new SpotifyService())->getRecentTrack();
    };

    $fetchWithExpiredAccessToken();
    $fetchWithExpiredAccessToken();
    config(['music-services.spotify.refresh_token' => 'pasted-into-env']);
    $fetchWithExpiredAccessToken();

    expect($sentRefreshTokens)->toBe(['refresh', 'rotated-1', 'pasted-into-env']);
});

it('only stores album art with an image extension', function (string $artworkFile, string $storedExtension) {
    config(['music-services.lastfm.enabled' => false]);
    $artworkUrl = "https://art.example/{$artworkFile}";
    Http::fake([
        'accounts.spotify.com/*' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
        'api.spotify.com/*' => Http::response([
            'is_playing' => true,
            'currently_playing_type' => 'track',
            'item' => [
                'name' => 'Song',
                'artists' => [['name' => 'Artist']],
                'album' => ['name' => 'Album', 'images' => [['url' => $artworkUrl]]],
            ],
        ]),
        'art.example/*' => Http::response('<?php echo 1;', 200, ['Content-Type' => 'image/png']),
    ]);

    Artisan::call('music:fetch');

    expect(Storage::disk('public')->files('album-art'))->toBe(['album-art/' . sha1($artworkUrl) . '.' . $storedExtension]);
})->with([
    'png' => ['cover.png', 'png'],
    'upper case' => ['cover.PNG', 'png'],
    'none' => ['cover', 'jpg'],
    'php' => ['cover.php', 'jpg'],
    'upper case php' => ['cover.PHP', 'jpg'],
    'svg' => ['cover.svg', 'jpg'],
]);

it('only reports listenbrainz being unreachable after five failed checks in a row', function () {
    config([
        'music-services.spotify.enabled' => false,
        'music-services.lastfm.enabled' => false,
        'music-services.listenbrainz' => ['enabled' => true, 'token' => 'token', 'username' => 'adam'],
        'cache.default' => 'database',
        'cache.stores.database.connection' => 'sqlite',
    ]);
    Exceptions::fake();
    $listenBrainzIsUp = false;
    Http::fake(function () use (&$listenBrainzIsUp) {
        return $listenBrainzIsUp ? Http::response(['payload' => ['listens' => []]]) : throw new ConnectionException('Timed out');
    });
    $check = fn (int $times) => collect()->range(1, $times)->each(fn () => Artisan::call('music:fetch'));

    $check(5);
    $listenBrainzIsUp = true;
    $check(1);
    $listenBrainzIsUp = false;
    $check(5);
    Exceptions::assertNothingReported();

    $check(1);
    Exceptions::assertReportedCount(1);
    Exceptions::assertReported(ConnectionException::class);
});
