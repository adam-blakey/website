@props([
    'latestTrack',
    'randomPost',
    'nextConcert',
])

@php
    $signposts = [
        ['name' => 'Career', 'description' => 'Where I\'ve worked and studied', 'icon' => 'briefcase-outline', 'url' => route('about.timeline')],
        ['name' => 'Projects', 'description' => 'Websites and software I\'ve built', 'icon' => 'code-tags', 'url' => route('interests.software') . '#projects'],
        ['name' => 'Talks', 'description' => 'Slides, recordings and demos', 'icon' => 'presentation', 'url' => route('about.talks')],
        ['name' => 'Concerts', 'description' => 'Where to hear me play next', 'icon' => 'music-note-outline', 'url' => route('interests.music') . '#upcoming-concerts'],
        ['name' => 'Blog', 'description' => 'Travel, Scouting and programming', 'icon' => 'post-outline', 'url' => route('blog.index')],
        ['name' => 'Contact', 'description' => 'Send me a message', 'icon' => 'email-outline', 'url' => route('contact')],
    ];
@endphp

<x-layout>
    <x-card-grid :columns="3">
        <x-card-grid-item :colSpan="3" title="In short">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex items-center">
                    <x-img class="my-4 md:h-32 md:w-32 h-24 w-24 max-w-none rounded-lg shadow-lg" src="resources/img/adam.jpg" sizes="(min-width: 768px) 128px, 96px" caption="Adam's face" />
                    <div>
                        <p class="ml-4 md:w-64">Hi there, I'm Adam. In short, I'm a software engineer at Capital One, clarinettist, Scout, and fan of all things maths. <x-a view="about">More about me</x-a></p>
                        <div class="ml-4 flex gap-2 mt-2 flex-wrap">
                            @foreach (config('socials.platforms') as $platform)
                                <x-a href="{{ $platform['url'] }}" class="text-gray-500 hover:text-white transition-colors" title="{{ $platform['name'] }}" :noUnderline="true" :noExternalIcon="true" aria-label="Adam's profile on {{ $platform['name'] }}">
                                    @if ($platform['use-simple-icons'])
                                        {!! $si($platform['icon'], 'inline mr-1 mt-1', 24) !!}
                                    @else
                                        {!! $mdi($platform['icon'], 'inline', 32) !!}
                                    @endif
                                </x-a>
                            @endforeach
                        </div>
                    </div>
                </div>
                <ul class="grid flex-1 content-center gap-x-6 gap-y-3 mt-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($signposts as $signpost)
                        <li>
                            <x-a href="{{ $signpost['url'] }}" class="group flex items-start gap-2 rounded-lg p-2 -m-2 hover:bg-gray-700" :noUnderline="true">
                                {!! $mdi($signpost['icon'], 'shrink-0 mt-0.5 text-blue-400', 20) !!}
                                <span>
                                    <span class="block font-semibold text-gray-200 group-hover:underline">{{ $signpost['name'] }}</span>
                                    <span class="block text-gray-400">{{ $signpost['description'] }}</span>
                                </span>
                            </x-a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-card-grid-item>

        <x-card-grid-item.listening :track="$latestTrack" />
        <x-card-grid-item.blog-post :post="$randomPost" />
        <x-card-grid-item.concert :concert="$nextConcert" title="Next concert" />
    </x-card-grid>
</x-layout>
