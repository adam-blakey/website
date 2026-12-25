<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Concert extends Model
{
    public const ENSEMBLES = [
        'Blackwood Clarinets' => [
            'website' => 'https://blackwoodclarinets.co.uk',
            'icon' => 'https://blackwoodclarinets.co.uk/wp-content/uploads/2024/01/cropped-Icon-32x32.png',
        ],
        'Cirrus Clarinet Quartet' => [
            'website' => 'https://cirrusquartet.uk',
            'icon' => 'https://cirrusquartet.uk/wp-content/uploads/2024/09/C-white-300x300.png',
        ],
        'Nottingham Symphonic Wind Orchestra' => [
            'website' => 'https://nsw.org.uk/nswo/',
            'icon' => 'https://nsw.org.uk/wp-content/uploads/2022/04/logo-small-150x150.jpg',
        ],
        'Nottingham Wind Ensemble' => [
            'website' => 'https://nsw.org.uk/nwe/',
            'icon' => 'https://nsw.org.uk/wp-content/uploads/2022/04/logo-small-150x150.jpg',
        ],
        'Nottinghamshire Police Band' => [
            'website' => 'https://nottspoliceband.co.uk/',
            'icon' => 'https://nottspoliceband.co.uk/wp-content/uploads/2025/05/Notts-Police-Band-C111R-White-v01-244x300.png',
        ],
        'Equilibrium Symphony Orchestra' => [
            'website' => 'https://www.instagram.com/equilibrium_orchestra/',
            'icon' => '/img/ensembles/equilibrium.jpg',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'start_datetime',
        'end_datetime',
        'location',
        'address',
        'poster_url',
        'ticket_url',
        'event_url',
        'ensemble',
        'external_id',
        'keep_local_edits',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'keep_local_edits' => 'boolean',
    ];

    /**
     * Get the location for the concert.
     */
    protected function location(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => html_entity_decode($value, ENT_QUOTES)
        );
    }

    /**
     * Get the URL for the concert.
     */
    public function getUrlAttribute(): string
    {
        return route('interests.music', [], false) . '#concert-' . $this->id;
    }

    public function getMapUrlAttribute(): ?string
    {
        if (blank($this->location) || $this->location === 'TBA') {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(implode(', ', array_filter([$this->location, $this->address])));
    }

    public function getEnsembleWebsiteAttribute(): ?string
    {
        return self::ENSEMBLES[$this->ensemble]['website'] ?? null;
    }

    public function getEnsembleIconAttribute(): ?string
    {
        return self::ENSEMBLES[$this->ensemble]['icon'] ?? null;
    }

    /**
     * Get the formatted start date.
     */
    public function getFormattedStartDateAttribute(): string
    {
        return $this->start_datetime->format('jS F Y');
    }

    /**
     * Get the formatted start time.
     */
    public function getFormattedStartTimeAttribute(): string
    {
        return $this->start_datetime->format('H:i');
    }

    /**
     * Get the formatted end time.
     */
    public function getFormattedEndTimeAttribute(): ?string
    {
        return $this->end_datetime ? $this->end_datetime->format('H:i') : null;
    }

    /**
     * Get the formatted time range.
     */
    public function getFormattedTimeRangeAttribute(): string
    {
        if ($this->start_datetime->format('H:i') === '00:00') {
            return 'Time TBC';
        }

        $startTime = $this->formatted_start_time;
        $endTime = $this->formatted_end_time;

        return $endTime ? "$startTime – $endTime" : $startTime;
    }

    /**
     * Scope a query to only include upcoming concerts.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_datetime', '>=', Carbon::now())->orderBy('start_datetime', 'asc');
    }

    /**
     * Scope a query to only include past concerts.
     */
    public function scopePast($query)
    {
        return $query->where('start_datetime', '<', Carbon::now())->orderBy('start_datetime', 'desc');
    }

    /**
     * Get the next upcoming concert.
     */
    public static function getNextConcert()
    {
        return self::upcoming()->first();
    }
}
