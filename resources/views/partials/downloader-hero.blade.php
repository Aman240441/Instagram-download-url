{{-- Hero Section --}}
<section class="hero-gradient text-white pt-10 pb-14 sm:pt-14 sm:pb-16 px-4">
    <div class="max-w-4xl mx-auto text-center">
        <h1 class="text-white tracking-tight leading-tight">
            {{ $heroTitle ?? __('ui.hero_title') }}
        </h1>
        <p class="mt-3 text-white/90 max-w-2xl mx-auto">
            {{ $heroSubtitle ?? __('ui.hero_subtitle') }}
        </p>

        {{-- Platform Quick Indicators --}}
        <div class="mt-7 flex flex-wrap items-center justify-center gap-2 sm:gap-2.5">
            @php
                $heroIcons = [
                    ['slug' => 'instagram', 'label' => 'Instagram', 'url' => '/instagram-downloader.html'],
                    ['slug' => 'youtube', 'label' => 'YouTube', 'url' => '/youtube-downloader.html'],
                    ['slug' => 'pinterest', 'label' => 'Pinterest', 'url' => '/pinterest-downloader.html'],
                    ['slug' => 'facebook', 'label' => 'Facebook', 'url' => '/facebook-downloader.html'],
                    ['slug' => 'twitter', 'label' => 'X (Twitter)', 'url' => '/twitter-downloader.html'],
                    ['slug' => 'tiktok', 'label' => 'TikTok', 'url' => '/tiktok-downloader.html'],
                    ['slug' => 'vimeo', 'label' => 'Vimeo', 'url' => '/vimeo-downloader.html'],
                    ['slug' => 'soundcloud', 'label' => 'SoundCloud', 'url' => '/soundcloud-downloader.html'],
                    ['slug' => 'reddit', 'label' => 'Reddit', 'url' => '/reddit-downloader.html'],
                ];
            @endphp
            @foreach($heroIcons as $item)
                <a href="{{ url($item['url']) }}" data-platform-pill="{{ $item['slug'] }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" class="h-11 w-11 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-sm flex items-center justify-center transition">
                    <x-platform-logo :slug="$item['slug']" class="w-8 h-8 shadow-sm" />
                </a>
            @endforeach
            <a href="{{ url('/#supported-platforms') }}" class="h-11 px-3.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-sm flex items-center justify-center text-xs font-semibold transition">
                + More
            </a>
        </div>

        {{-- Main URL Input Bar --}}
        <form id="mg-analyze-form" class="mt-7 max-w-3xl mx-auto">
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-2 shadow-2xl flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="flex-1 flex items-center gap-2 px-3">
                    <i data-lucide="link" class="w-5 h-5 text-slate-400 shrink-0"></i>
                    <input
                        id="mg-url-input"
                        type="url"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="{{ __('ui.input_placeholder') }}"
                        class="w-full py-2.5 bg-transparent text-slate-900 dark:text-white placeholder-slate-400 text-sm sm:text-base focus:outline-none"
                        required
                    >
                    <span id="mg-detected-platform" class="hidden shrink-0 px-2.5 py-1 rounded-lg bg-violet-100 dark:bg-violet-900/60 text-violet-700 dark:text-violet-300 text-xs font-semibold"></span>
                    <button type="button" id="mg-clear-btn" aria-label="{{ __('ui.btn_clear') }}" class="hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2 px-1 sm:px-0">
                    <button type="button" id="mg-paste-btn" class="flex-1 sm:flex-initial px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 text-sm font-semibold inline-flex items-center justify-center gap-1.5 transition">
                        <i data-lucide="clipboard-paste" class="w-4 h-4"></i>
                        <span>{{ __('ui.btn_paste') }}</span>
                    </button>
                    <button type="submit" id="mg-submit-btn" class="flex-1 sm:flex-initial px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5 shadow-md transition disabled:opacity-60">
                        <span>{{ __('ui.btn_get_media') }}</span>
                        <i data-lucide="arrow-down-to-line" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </form>

        <div id="mg-status-box" class="hidden max-w-3xl mx-auto text-left"></div>

        {{-- Trust Badges --}}
        <div class="mt-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-white/85 font-medium">
            <span class="inline-flex items-center gap-1.5"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> {{ __('ui.badge_hq') }}</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="music" class="w-3.5 h-3.5"></i> {{ __('ui.badge_separate') }}</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="layers" class="w-3.5 h-3.5"></i> {{ __('ui.badge_formats') }}</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i> {{ __('ui.badge_secure') }}</span>
        </div>
    </div>
</section>

{{-- Dynamic Media Preview & Download Selection --}}
<section id="mg-result-section" class="hidden max-w-5xl mx-auto px-4 -mt-6 relative z-10"></section>
