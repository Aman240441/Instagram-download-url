@php
    $locale = app()->getLocale();
    $locales = config('mediagrab.supported_locales', []);
    $dir = $locales[$locale]['dir'] ?? 'ltr';
    $siteName = config('app.name', 'Akaria Innovations');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seoTitle ?? ('Akaria Innovations — ' . __('ui.tagline')) }}</title>
    <meta name="description" content="{{ $seoDescription ?? __('ui.hero_subtitle') }}">
    <meta name="robots" content="{{ $robotsMeta ?? (request()->has('q') ? 'noindex, follow' : 'index, follow') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('images/akaria/logo-blue.png') }}" type="image/png">
    @foreach($locales as $code => $info)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ url()->current() }}?lang={{ $code }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Akaria Innovations">
    <meta property="og:title" content="{{ $seoTitle ?? 'Akaria Innovations' }}">
    <meta property="og:description" content="{{ $seoDescription ?? __('ui.hero_subtitle') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage ?? asset('images/akaria/logo-blue.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle ?? 'Akaria Innovations' }}">
    <meta name="twitter:description" content="{{ $seoDescription ?? __('ui.hero_subtitle') }}">

    @if(config('services.seo.gsc_verification'))
        <meta name="google-site-verification" content="{{ config('services.seo.gsc_verification') }}">
    @endif
    @if(config('services.seo.bing_verification'))
        <meta name="msvalidate.01" content="{{ config('services.seo.bing_verification') }}">
    @endif

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "Akaria Innovations",
        "url": "{{ url('/') }}",
        "logo": "{{ asset('images/akaria/logo-blue.png') }}",
        "sameAs": ["https://akariainnovations.com"]
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebSite",
        "name": "Akaria Innovations Media, Image & PDF Suite",
        "url": "{{ url('/') }}"
    }
    </script>

    <script>
        (function() {
            const saved = localStorage.getItem('mg_theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
        window.MG_TRANS = @json(__('ui'));
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased">
    {{-- Header --}}
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center shrink-0" aria-label="Akaria Innovations">
                <picture class="inline-flex items-center dark:bg-white/95 dark:px-2 dark:py-1 dark:rounded-lg transition">
                    <source srcset="{{ asset('images/akaria/logo-blue.webp') }}" type="image/webp">
                    <img src="{{ asset('images/akaria/logo-blue.png') }}" alt="Akaria Innovations" class="h-8 sm:h-9 w-auto object-contain" loading="eager">
                </picture>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">{{ __('ui.nav_home') }}</a>

                <div class="relative group">
                    <a href="{{ route('home') }}#media-tools" class="px-3.5 py-2 rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white inline-flex items-center gap-1">
                        <span>{{ __('ui.nav_tools') }}</span>
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </a>
                    <div class="hidden group-hover:block transition-all duration-150 absolute left-0 top-full pt-2 w-64 z-50">
                        <div class="rounded-xl bg-white dark:bg-slate-900 shadow-xl border border-slate-200 dark:border-slate-800 p-2 grid gap-0.5 text-xs">
                            <a href="{{ url('/video-to-mp3.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Video to MP3 Converter</a>
                            <a href="{{ url('/video-audio-editor.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Remove / Add Audio in Video</a>
                            <a href="{{ url('/video-converter.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Video Format Converter</a>
                            <a href="{{ url('/audio-converter.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Audio Format Converter</a>
                            <a href="{{ url('/image-converter.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Image Converter (JPG/PNG/WEBP/AVIF)</a>
                            <a href="{{ url('/video-compressor.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Video Compressor</a>
                            <a href="{{ url('/image-compressor.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Image Compressor</a>
                            <a href="{{ url('/video-metadata-viewer.html') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">Video Metadata Viewer</a>
                        </div>
                    </div>
                </div>

                <div class="relative group">
                    <a href="{{ url('/pdf-tools') }}" class="px-3.5 py-2 rounded-lg inline-flex items-center gap-1 {{ request()->routeIs('pdf.*') ? 'bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                        <span>PDF Tools</span>
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </a>
                    <div class="hidden group-hover:block transition-all duration-150 absolute left-0 top-full pt-2 w-[540px] max-w-[calc(100vw-2rem)] z-50">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 shadow-xl border border-slate-200 dark:border-slate-800 p-4 grid grid-cols-3 gap-4 text-xs">
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white mb-1.5 uppercase text-[10px] tracking-wider">Organize &amp; Optimize</div>
                                <a href="{{ url('/pdf-tools') }}" class="block py-1 font-semibold text-violet-600 hover:underline">All PDF Tools →</a>
                                <a href="{{ url('/merge-pdf.html') }}" class="block py-1 hover:text-violet-600">Merge PDF</a>
                                <a href="{{ url('/split-pdf.html') }}" class="block py-1 hover:text-violet-600">Split PDF</a>
                                <a href="{{ url('/organize-pdf.html') }}" class="block py-1 hover:text-violet-600">Organize PDF</a>
                                <a href="{{ url('/compress-pdf.html') }}" class="block py-1 hover:text-violet-600">Compress PDF</a>
                                <a href="{{ url('/resize-pdf.html') }}" class="block py-1 hover:text-violet-600">Resize PDF</a>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white mb-1.5 uppercase text-[10px] tracking-wider">Convert</div>
                                <a href="{{ url('/image-to-pdf.html') }}" class="block py-1 hover:text-violet-600">Image to PDF</a>
                                <a href="{{ url('/jpg-to-pdf.html') }}" class="block py-1 hover:text-violet-600">JPG to PDF</a>
                                <a href="{{ url('/pdf-to-jpg.html') }}" class="block py-1 hover:text-violet-600">PDF to JPG</a>
                                <a href="{{ url('/pdf-to-png.html') }}" class="block py-1 hover:text-violet-600">PDF to PNG</a>
                                <a href="{{ url('/pdf-to-text.html') }}" class="block py-1 hover:text-violet-600">PDF to Text</a>
                                <a href="{{ url('/html-to-pdf.html') }}" class="block py-1 hover:text-violet-600">HTML to PDF</a>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white mb-1.5 uppercase text-[10px] tracking-wider">Edit &amp; Security</div>
                                <a href="{{ url('/edit-pdf.html') }}" class="block py-1 hover:text-violet-600">Edit PDF</a>
                                <a href="{{ url('/crop-pdf.html') }}" class="block py-1 hover:text-violet-600">Crop PDF</a>
                                <a href="{{ url('/watermark-pdf.html') }}" class="block py-1 hover:text-violet-600">Add Watermark</a>
                                <a href="{{ url('/add-page-numbers.html') }}" class="block py-1 hover:text-violet-600">Page Numbers</a>
                                <a href="{{ url('/redact-pdf.html') }}" class="block py-1 hover:text-violet-600">Redact PDF</a>
                                <a href="{{ url('/unlock-pdf.html') }}" class="block py-1 hover:text-violet-600">Unlock PDF</a>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="{{ route('blog.index') }}" class="px-3.5 py-2 rounded-lg {{ request()->routeIs('blog.*') ? 'bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">Blog</a>
                <a href="{{ url('/faq') }}" class="px-3.5 py-2 rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white">{{ __('ui.nav_faq') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                <button type="button" id="mg-theme-toggle" aria-label="Toggle dark mode" class="h-9 w-9 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                    <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                </button>

                <form method="GET" action="{{ url()->current() }}" class="inline-block">
                    <select name="lang" onchange="this.form.submit()" aria-label="Language" class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        @foreach($locales as $code => $info)
                            <option value="{{ $code }}" {{ $locale === $code ? 'selected' : '' }}>{{ $info['flag'] }} {{ strtoupper($code) }}</option>
                        @endforeach
                    </select>
                </form>

                <button type="button" id="mg-mobile-menu-btn" aria-label="Open menu" class="md:hidden h-9 w-9 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-700 dark:text-slate-200">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        {{-- Mobile Nav --}}
        <div id="mg-mobile-menu" class="hidden md:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 space-y-1 text-sm">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">{{ __('ui.nav_home') }}</a>
            <a href="{{ url('/video-to-mp3.html') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">Video to MP3</a>
            <a href="{{ url('/video-converter.html') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">Video Converter</a>
            <a href="{{ url('/image-converter.html') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">Image Studio</a>
            <a href="{{ url('/pdf-tools') }}" class="block px-3 py-2 rounded-lg font-medium text-violet-600 hover:bg-slate-100 dark:hover:bg-slate-800">PDF Studio</a>
            <a href="{{ route('blog.index') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">Blog</a>
            <a href="{{ url('/faq') }}" class="block px-3 py-2 rounded-lg font-medium hover:bg-slate-100 dark:hover:bg-slate-800">{{ __('ui.nav_faq') }}</a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    @unless(View::hasSection('hideFooter'))
    <footer class="border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <div>
                <a href="https://akariainnovations.com" target="_blank" rel="noopener noreferrer" class="inline-flex items-center dark:bg-white/95 dark:px-2 dark:py-1 dark:rounded-lg">
                    <picture>
                        <source srcset="{{ asset('images/akaria/logo-blue.webp') }}" type="image/webp">
                        <img src="{{ asset('images/akaria/logo-blue.png') }}" alt="Akaria Innovations" class="h-7 w-auto object-contain" loading="lazy">
                    </picture>
                </a>
                <p class="mt-2.5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">&copy; {{ date('Y') }} Akaria Innovations. All rights reserved. Only process media and documents you own or have permission to use.</p>
            </div>
            <div>
                <div class="font-semibold text-slate-900 dark:text-white mb-2.5">Downloaders</div>
                <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-400">
                    <li><a href="{{ url('/video-downloader.html') }}" class="hover:text-violet-600">Direct Video Downloader</a></li>
                    <li><a href="{{ url('/audio-downloader.html') }}" class="hover:text-violet-600">Direct Audio Downloader</a></li>
                    <li><a href="{{ url('/reddit-downloader.html') }}" class="hover:text-violet-600">Reddit Downloader</a></li>
                    <li><a href="{{ url('/vimeo-downloader.html') }}" class="hover:text-violet-600">Vimeo Downloader</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-slate-900 dark:text-white mb-2.5">Media Tools</div>
                <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-400">
                    <li><a href="{{ url('/video-to-mp3.html') }}" class="hover:text-violet-600">Video to MP3</a></li>
                    <li><a href="{{ url('/video-converter.html') }}" class="hover:text-violet-600">Video Converter</a></li>
                    <li><a href="{{ url('/image-converter.html') }}" class="hover:text-violet-600">Image Studio</a></li>
                    <li><a href="{{ url('/pdf-tools') }}" class="hover:text-violet-600">PDF Studio</a></li>
                    <li><a href="{{ url('/video-metadata-viewer.html') }}" class="hover:text-violet-600">Metadata Viewer</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-slate-900 dark:text-white mb-2.5">Company &amp; Legal</div>
                <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-400">
                    <li><a href="{{ url('/about') }}" class="hover:text-violet-600">About Akaria Innovations</a></li>
                    <li><a href="{{ url('/contact') }}" class="hover:text-violet-600">Contact Us</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-violet-600">Blog &amp; Guides</a></li>
                    <li><a href="{{ url('/privacy-policy') }}" class="hover:text-violet-600">Privacy Policy</a></li>
                    <li><a href="{{ url('/terms-and-conditions') }}" class="hover:text-violet-600">Terms &amp; Conditions</a></li>
                    <li><a href="{{ url('/copyright-policy') }}" class="hover:text-violet-600">Copyright &amp; DMCA Policy</a></li>
                </ul>
            </div>
        </div>
    </footer>
    @endunless
</body>
</html>
