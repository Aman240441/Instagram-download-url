<div class="bg-[#F7F8FC] dark:bg-slate-950 py-10 sm:py-14 space-y-14 sm:space-y-16">

    {{-- 1. Introduction Section --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row items-center gap-6 sm:gap-8">
            <div class="w-full md:w-[340px] shrink-0">
                <x-platform-illustration type="intro" :platform="$platformSlug" :label="$landing['label']" />
            </div>
            <div class="flex-1 space-y-3 text-center md:text-left">
                <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#64748B] dark:text-slate-400">
                    <x-platform-logo :slug="$platformSlug" class="w-5 h-5" />
                    <span>Akaria Innovations • {{ $landing['label'] }}</span>
                </div>
                <h2 class="leading-snug">
                    {{ $landing['intro']['title'] }}
                </h2>
                <p class="font-medium">
                    {{ $landing['intro']['desc'] }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. How to Download Section --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                How to Download from {{ $landing['label'] }}?
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
            <p class="font-medium">
                Follow these three simple steps to analyze and save permitted {{ $landing['label'] }} media in your browser.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($landing['steps'] as $idx => $step)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-5 flex flex-col">
                    <div class="rounded-xl overflow-hidden mb-4">
                        <x-platform-illustration :type="$step['type']" :platform="$platformSlug" :label="$landing['label']" />
                    </div>
                    <h3 class="text-center">
                        {{ $idx + 1 }}. {{ $step['title'] }}
                    </h3>
                    <p class="mt-2 mg-card-desc text-center flex-1">
                        {{ $step['desc'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. Alternative Method Section --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                {{ $landing['alternative']['title'] }}
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
        </div>

        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 items-center gap-8">
            <div>
                <x-platform-illustration type="alt_method" :platform="$platformSlug" :label="$landing['label']" />
            </div>
            <div class="space-y-3">
                <p>{{ $landing['alternative']['intro'] }}</p>
                <ol class="list-decimal list-inside space-y-2.5 text-[16px] leading-[1.75] text-[#374151] dark:text-[#CBD5E1]">
                    @foreach($landing['alternative']['steps'] as $altStep)
                        <li>{!! $altStep !!}</li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 4. Why Choose Akaria Innovations? (Clean 2x2 Layout) --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                Choose Akaria Innovations for {{ $landing['label'] }}
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
            <p class="font-medium">
                Built for speed, clarity, cross-device compatibility, and privacy-respecting processing.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-8 max-w-4xl mx-auto">
            @foreach($landing['why'] as $item)
                <div class="text-center px-2">
                    <div class="mx-auto mb-2.5 h-10 w-10 rounded-xl bg-[#7C22F5]/10 text-[#7C22F5] flex items-center justify-center">
                        <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                    </div>
                    <h3 class="!text-[#7C22F5]">{{ $item['title'] }}</h3>
                    <p class="mt-2 mg-card-desc">
                        {{ $item['desc'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 5. Alternating Platform Features Cards --}}
    @if(!empty($landing['features']))
        <section class="max-w-[1100px] mx-auto px-4">
            <div class="text-center max-w-2xl mx-auto">
                <h2>
                    {{ $landing['features_heading'] }}
                </h2>
                <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
                <p class="font-medium">
                    {{ $landing['features_subtitle'] }}
                </p>
            </div>

            <div class="mt-8 space-y-6">
                @foreach($landing['features'] as $idx => $feat)
                    @php $imageLeft = ($idx % 2 === 1); @endphp
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-6 sm:p-8 flex flex-col {{ $imageLeft ? 'md:flex-row-reverse' : 'md:flex-row' }} items-center gap-6 sm:gap-8">
                        <div class="flex-1 space-y-3 text-center md:text-left">
                            <h3>
                                {{ $feat['title'] }}
                            </h3>
                            <p class="mg-card-desc">
                                {{ $feat['desc'] }}
                            </p>
                            @if(!empty($feat['links']))
                                <div class="pt-1 flex flex-wrap justify-center md:justify-start gap-2">
                                    @foreach($feat['links'] as $link)
                                        <a href="{{ url($link['url']) }}" class="text-xs font-semibold text-[#7C22F5] hover:underline inline-flex items-center gap-1">
                                            <span>{{ $link['label'] }}</span>
                                            <span>→</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="w-full md:w-[320px] shrink-0">
                            <x-platform-illustration :type="$feat['type']" :platform="$platformSlug" :label="$feat['title']" />
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6. Additional Information Section --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                {{ $landing['additional']['title'] }}
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-5 rounded-full"></div>
        </div>
        <div class="max-w-3xl mx-auto space-y-4 text-center">
            @foreach($landing['additional']['paragraphs'] as $para)
                <p>{{ $para }}</p>
            @endforeach
        </div>
    </section>

    {{-- 7. Frequently Asked Questions (FAQ) --}}
    @if(!empty($landing['faqs']))
        <section class="max-w-[1100px] mx-auto px-4">
            <div class="text-center max-w-2xl mx-auto">
                <h2>
                    Frequently Asked Questions (FAQ)
                </h2>
                <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
                <p class="font-medium">
                    Answers to common questions about {{ $landing['label'] }} downloads, supported formats, and privacy on Akaria Innovations.
                </p>
            </div>

            <div class="mt-8 max-w-4xl mx-auto space-y-6">
                @foreach($landing['faqs'] as $faq)
                    <div class="border-b border-[#E2E8F0] dark:border-slate-800 pb-5 last:border-b-0">
                        <h4 class="!text-[#7C22F5]">
                            {{ $faq['q'] }}
                        </h4>
                        <p class="mt-2 mg-faq-answer">
                            {{ $faq['a'] }}
                        </p>
                    </div>
                @endforeach

                @if(!empty($guide))
                    <div class="pt-2 text-center">
                        <a href="{{ route('blog.show', ['slug' => $guide['slug']]) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#7C22F5] hover:underline">
                            <span>Read Complete Guide: {{ $guide['tool_name'] }}</span>
                            <span>→</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif

</div>
