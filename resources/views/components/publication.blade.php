@props(['publication'])

<li class="border-b border-gray-200 dark:border-gray-700 pb-6 last:border-b-0">
    <h3 class="mb-1 text-lg font-semibold text-gray-900 dark:text-white">
        <x-a href="{{ $publication->link }}">{{ $publication->title }}</x-a>
    </h3>
    <p class="mb-1 text-sm font-normal text-gray-500 dark:text-gray-400">{{ $publication->authors }}</p>
    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
        {{ $publication->type }} · <span class="italic">{{ $publication->venue }}</span> · <time>{{ $publication->date->format('Y') }}</time>
    </div>
    @if($publication->doi)
        <div class="mt-1 text-sm font-normal text-gray-500 dark:text-gray-400">
            DOI: <x-a href="https://doi.org/{{ $publication->doi }}">{{ $publication->doi }}</x-a>
        </div>
    @endif
</li>
