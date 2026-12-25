@props([])

<x-layout>
    <x-card-grid :columns="3">
        <x-card-grid-item :colSpan="3" title="Adam Blakey">
            <div class="flex flex-col md:flex-row gap-6">
                <x-img src="resources/img/about-portrait.jpg" sizes="(min-width: 768px) 256px, 192px" caption="Photo of Adam looking out over the Scottish/English border" class="h-48 w-48 md:h-64 md:w-64 max-w-none rounded-lg shadow-lg object-cover" />
                <div>
                    <div class="mb-2">
                        Hi there, I'm Adam 👋 I work at Capital One in our Site Reliability Engineering team, supporting the backend Java services on AWS that power our journey for new customers. I'm someone who has a real focus on reliable and well-protected software, which is especially important in our current era (where there seems to be a serious vulnerability in the news every other day).
                    </div>
                    <div class="mb-2">
                        💼 Before Capital One, I was a full-stack developer at Savoy Systems, who make ticketing software for cinemas and theatres. My work there was mostly around improving customer and developer experience: I produced data visualisation tools for customers to explore their own data, and introduced project management tooling for developers around our source code. I also had a large input on a modernisation project, porting our source code from Delphi to C# (Blazor).
                    </div>
                    <div class="mb-2">
                        🧑‍🔬 In 2024, I completed a Mathematics PhD at the University of Nottingham, where I built scientific software to simulate blood flow and nutrient transport within the human placenta. The work has been published in <x-a href="https://doi.org/10.1002/mrm.30379">Magnetic Resonance in Medicine</x-a> and <x-a href="https://doi.org/10.1371/journal.pcbi.1013965">PLOS Computational Biology</x-a>, and my talk on the work won best talk at the British Applied Mathematics Colloquium.
                    </div>
                    <div class="mb-2">
                        🧑‍💻 My main languages are the interesting cocktail of Java, C#, Delphi, Fortran, PHP, and Python. In my spare time, I build websites and bespoke tools in PHP (usually Laravel), including <x-a href="https://readererer.blakey.family">Readererer</x-a>: an attendance diary web app that local music groups use every day.
                    </div>
                    <div class="mb-2">
                        🎤 I'm passionate about mentoring others in tech and the resurgence of the tech community in Nottingham. I taught on Nottingham's first-year Python course (winning a <x-a view="about.awards">PGR Demonstrator Award</x-a>), you'll see me as a regular at tech meetups, and I'm one of the maintainers for <x-a href="https://nottingham.digital">nottingham.digital</x-a>.
                    </div>
                    <div class="mb-2">
                        ✅ Outside work, I've been a trustee of three local charities and served on the committees of three more. As a tech-minded fella, I look after the websites for several local organisations (such as <x-a href="https://2ndbeeston.org.uk">2nd Beeston</x-a>, <x-a href="https://swnotts-scouts.org.uk">SW Notts Scouts</x-a>, and <x-a href="https://nsw.org.uk">Nottingham Symphonic Winds</x-a>). I've volunteered with the <x-a view="interests.scouts">Scouts</x-a> every week since 2015 and am most recently the Group Lead Volunteer at 2nd Beeston Sea Scouts.
                    </div>
                    <div class="mb-2">
                        🎵 I'm also a keen <x-a view="interests.music">clarinettist</x-a>, playing in multiple ensembles in Nottingham.
                    </div>
                </div>
            </div>
        </x-card-grid-item>
        <x-card-grid-item :colSpan="3" title="Recent-ish timeline" view="about.timeline">
            <x-timeline :entries="array_slice($layoutTimelineEntries, 0, 3)" />
            <x-a view="about.timeline" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700" :noUnderline="true">
                Full timeline
                {!! $mdi('arrow-right', 'pl-1') !!}
            </x-a>
        </x-card-grid-item>
        <x-card-grid-item :colSpan="1" title="Latest award" view="about.awards">
            <ul class="space-y-6 mt-5">
                <x-award :award="$layoutAwards->first()" />
            </ul>
            <x-a view="about.awards" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700" :noUnderline="true">
                All awards & honours
                {!! $mdi('arrow-right', 'pl-1') !!}
            </x-a>
        </x-card-grid-item>
        <x-card-grid-item :colSpan="1" title="Latest qualification" view="about.qualifications">
            <ul class="space-y-6 mt-5">
                <x-qualification :qualification="$layoutQualifications[0]" />
            </ul>
            <x-a view="about.qualifications" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700" :noUnderline="true">
                Qualifications & certifications
                {!! $mdi('arrow-right', 'pl-1') !!}
            </x-a>
        </x-card-grid-item>
        <x-card-grid-item :colSpan="1" title="Latest talk" view="about.talks">
            <ul class="space-y-6 mt-5">
                <x-talk :talk="$layoutTalks->first()" />
            </ul>
            <x-a view="about.talks" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700" :noUnderline="true">
                All talks & presentations
                {!! $mdi('arrow-right', 'pl-1') !!}
            </x-a>
        </x-card-grid-item>
        <x-card-grid-item :colSpan="3" title="Publications">
            <ul class="space-y-6 mt-5">
                @foreach($layoutPublications as $publication)
                    <x-publication :publication="$publication" />
                @endforeach
            </ul>
            <x-a href="https://orcid.org/0000-0002-2203-3271">ORCID: 0000-0002-2203-3271</x-a>
        </x-card-grid-item>
    </x-card-grid>
</x-layout>
