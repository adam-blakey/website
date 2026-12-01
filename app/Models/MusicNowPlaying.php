<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MusicNowPlaying extends Model
{
    protected $fillable = [
        'track_name',
        'artist_name',
        'album_name',
        'played_at',
        'artwork_url',
        'source',  // To track which service provided this data
        'metadata', // For any service-specific additional data
        'track_mbid',
        'artist_mbid',
        'album_mbid'
    ];

    protected $casts = [
        'played_at' => 'datetime',
        'metadata' => 'array'
    ];

    public static function getLatest(): ?self
    {
        $latest = self::latest('played_at')->first();
        if (!$latest || $latest->source === 'spotify') {
            return $latest;
        }

        $latestSpotify = self::where('source', 'spotify')->latest('played_at')->first();
        if (!$latestSpotify?->isSameTrackAs($latest)) {
            return $latest;
        }

        $latestSpotify->played_at = $latest->played_at;
        return $latestSpotify;
    }

    public function isSameTrackAs(self $other): bool
    {
        return self::normaliseForMatching($this->track_name) === self::normaliseForMatching($other->track_name)
            && self::normaliseForMatching(self::firstArtist($this->artist_name)) === self::normaliseForMatching(self::firstArtist($other->artist_name));
    }

    private static function firstArtist(?string $artists): string
    {
        return preg_split('/,|&|\s(?:feat\.?|ft\.?|featuring)\s/iu', (string) $artists)[0];
    }

    private static function normaliseForMatching(?string $text): string
    {
        $withoutVersionSuffix = preg_replace('/\s+[(\[].*|\s+-\s.*/u', '', (string) $text);
        return preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower($withoutVersionSuffix));
    }

    private static string $BASE_MB_URL = 'https://musicbrainz.org/';
    private static string $BASE_LB_URL = 'https://listenbrainz.org/';
    private static string $TRACK_URL = 'recording/';
    private static string $ARTIST_URL = 'artist/';
    private static string $ALBUM_URL = 'release/';

    public function getTrackUrlAttribute(): string
    {
        if ($this->track_mbid == "") {
            return $this->metadata['track_url'] ?? "";
        }

        return self::$BASE_MB_URL . self::$TRACK_URL . $this->track_mbid;
    }

    public function getArtistUrlAttribute(): string
    {
        if ($this->artist_mbid == "") {
            return $this->metadata['artist_url'] ?? "";
        }

        return self::$BASE_LB_URL . self::$ARTIST_URL . $this->artist_mbid;
    }

    public function getAlbumUrlAttribute(): string
    {
        if ($this->album_mbid == "") {
            return $this->metadata['album_url'] ?? "";
        }

        return self::$BASE_LB_URL . self::$ALBUM_URL . $this->album_mbid;
    }
}
