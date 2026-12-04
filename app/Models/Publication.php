<?php

namespace App\Models;

use Carbon\Carbon;

class Publication {
    public string $title;
    public string $authors;
    public string $venue;
    public string $type;
    public Carbon $date;
    public string $link;

    public function __construct(array $attributes = [])
    {
        $this->title = $attributes['title'] ?? '';
        $this->authors = $attributes['authors'] ?? '';
        $this->venue = $attributes['venue'] ?? '';
        $this->type = $attributes['type'] ?? '';
        $this->date = Carbon::parse($attributes['date'] ?? 'now');
        $this->link = $attributes['link'] ?? '';
    }
}
