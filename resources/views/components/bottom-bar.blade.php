@props(['taggedVersion', 'latestTrack', 'programmingTime'])

@php
    $segments = request()->segments() ?: ['welcome'];
    $versionUrl = preg_match('/\+pr(\d+)$/', $taggedVersion ?? '', $pullRequest)
        ? "https://github.com/adam-blakey/website/pull/{$pullRequest[1]}"
        : 'https://github.com/adam-blakey/website/releases/tag/v' . strtok($taggedVersion ?? '1.0.0', '-+');
@endphp

<footer class="fixed lg:static bottom-0 left-0 right-0 z-30 shrink-0 bg-gray-700 text-xs text-gray-400">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between sm:h-7 px-3 py-1 sm:py-0 gap-1 sm:gap-4">
        <!-- Breadcrumbs for the current page -->
        <div class="flex items-center gap-0.5 min-w-0 overflow-x-auto whitespace-nowrap select-none">
            <a class="rounded px-1 hover:bg-gray-600 hover:text-white" href="/">adam-blakey</a>
            @foreach ($segments as $segment)
                {!! $mdi('chevron-right', 'shrink-0 text-gray-500', 14) !!}
                <a class="rounded px-1 hover:bg-gray-600 hover:text-white {{ $loop->last ? 'text-gray-200' : '' }}" href="/{{ implode('/', array_slice(request()->segments(), 0, $loop->iteration)) }}">{{ $segment }}{{ $loop->last ? '.md' : '' }}</a>
            @endforeach
        </div>

        <div class="flex items-center justify-between sm:justify-end gap-3 min-w-0 whitespace-nowrap">
            <a class="flex items-center gap-1 min-w-0 rounded px-1 hover:bg-gray-600 hover:text-white" href="{{ route('now') }}" title="{{ $latestTrack ? 'Currently listening to ' . $latestTrack->track_name . ' by ' . $latestTrack->artist_name : 'Not currently listening to music' }}">
                {!! $mdi('music-box', 'shrink-0' . ($latestTrack ? ' text-sky-400 motion-safe:animate-bounce' : ''), 13) !!}
                <span class="truncate">{{ $latestTrack ? $latestTrack->track_name . ' – ' . $latestTrack->artist_name : 'Nothing playing' }}</span>
            </a>
            <a class="flex items-center gap-1 shrink-0 rounded px-1 hover:bg-gray-600 hover:text-white" href="{{ route('now') }}">{!! $mdi('clock-outline', $programmingTime && preg_match('/[1-9]/', $programmingTime) ? 'text-blue-400' : '', 13) !!} {{ $programmingTime ?? '0 hrs' }} <span class="sr-only sm:not-sr-only">programming</span></a>
            <span class="hidden md:inline">UTF-8</span>
            @if (config('services.goatcounter.code'))
                <x-a class="flex items-center gap-1 shrink-0 rounded px-1 hover:bg-gray-600 hover:text-white" href="https://{{ config('services.goatcounter.code') }}.goatcounter.com" title="Public visitor stats" :noUnderline="true" :noExternalIcon="true">{!! $mdi('eye-outline', '', 13) !!} <span id="visit-count">–</span> <span class="sr-only sm:not-sr-only">visits</span></x-a>
                <script>
                    fetch('https://{{ config('services.goatcounter.code') }}.goatcounter.com/counter/TOTAL.json')
                        .then((response) => response.json())
                        .then(({ count }) => document.getElementById('visit-count').textContent = count)
                        .catch(() => {});
                </script>
            @endif
            <x-a href="{{ $versionUrl }}" class="flex items-center gap-1 shrink-0 rounded px-1 hover:bg-gray-600 hover:text-white" :noUnderline="true" :noExternalIcon="true">{!! $mdi('tag-outline', '', 13) !!} v{{ $taggedVersion ?? '1.0.0' }}</x-a>
        </div>
    </div>
</footer>
