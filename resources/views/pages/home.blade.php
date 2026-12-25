@extends('layouts.app')

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": "Akaria Innovations",
    "url": "{{ url('/') }}",
    "applicationCategory": "MultimediaApplication",
    "operatingSystem": "All",
    "description": "{{ $seoDescription }}"
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {
            "@@type": "Question",
            "name": "Are Image Studio and PDF Studio really processed in my browser?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Yes. All 38 PDF Studio tools and core Image Studio operations run locally using PDF.js, pdf-lib, Canvas, and Web Workers without uploading your files to a server."
            }
        },
        {
            "@@type": "Question",
            "name": "How does the Media Downloader handle privacy and temporary files?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "We require no account login and keep zero permanent media archives. Any temporary server-side stream merging or FFmpeg fallback files expire automatically after {{ config('mediagrab.temp_retention_minutes', 30) }} minutes."
            }
        },
        {
            "@@type": "Question",
            "name": "Which platforms and formats are supported?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "We support authorized public downloads for Reddit, Vimeo, Dailymotion, Pinterest, YouTube, and direct MP4/WEBM/MP3/WAV/JPG/PNG URLs, plus transparent status notes for API-restricted platforms like Instagram and Facebook."
            }
        },
        {
            "@@type": "Question",
            "name": "Where can I learn how to use each tool?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Visit our Blog & Guides section for step-by-step tutorials covering all functional tools across Media, Image, and PDF Studios."
            }
        }
    ]
}
</script>
@endpush

@section('content')
@include('partials.downloader-hero')

{{-- Supported Platforms Strip --}}
<section id="supported-platforms" class="scroll-mt-20 max-w-6xl mx-auto px-4 mt-10">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-bold text-slate-900 dark:text-white">{{ __('ui.nav_platforms') }}</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">{{ $platforms->count() }} Integrations</span>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5">
            @php
                $platRoutes = [
                    'instagram' => '/instagram-downloader.html',
                    'youtube' => '/youtube-downloader.html',
                    'soundcloud' => '/soundcloud-downloader.html',
                    'pinterest' => '/pinterest-downloader.html',
                    'facebook' => '/facebook-downloader.html',
                    'twitter' => '/twitter-downloader.html',
                    'tiktok' => '/tiktok-downloader.html',
                    'threads' => '/threads-downloader.html',
                    'snapchat' => '/snapchat-downloader.html',
                    'vimeo' => '/vimeo-downloader.html',
                    'dailymotion' => '/dailymotion-downloader.html',
                    'reddit' => '/reddit-downloader.html',
                    'direct_video' => '/video-downloader.html',
                    'direct_audio' => '/audio-downloader.html',
                    'direct_image' => '/image-downloader.html',
                ];
            @endphp
            @foreach($platforms as $plat)
                <a href="{{ url($platRoutes[$plat->slug] ?? '/#supported-platforms') }}" class="px-3 py-2.5 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 hover:border-violet-400 dark:hover:border-violet-600 flex items-center justify-between gap-2 transition">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-platform-logo :slug="$plat->slug" class="w-6 h-6 shrink-0" />
                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $plat->name }}</span>
                    </div>
                    <span class="shrink-0 h-2 w-2 rounded-full {{ $plat->integration_status === 'supported' ? 'bg-emerald-500' : ($plat->integration_status === 'limited' ? 'bg-amber-500' : 'bg-slate-400') }}" title="{{ ucfirst($plat->integration_status) }}"></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- Media Tools Grid --}}
<section id="media-tools" class="scroll-mt-20 max-w-6xl mx-auto px-4 mt-12">
    <h2 class="mb-5">Built-in FFmpeg Media Tools</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach([
            ['url' => '/video-to-mp3.html', 'title' => 'Video to MP3', 'desc' => 'Extract clean MP3, M4A, or WAV audio from video files.', 'icon' => 'music'],
            ['url' => '/video-audio-editor.html', 'title' => 'Remove / Add Audio', 'desc' => 'Mute videos or add custom MP3/WAV audio onto video.', 'icon' => 'volume-x'],
            ['url' => '/video-converter.html', 'title' => 'Video Converter', 'desc' => 'Remux or convert MP4, WEBM, MKV, and MOV.', 'icon' => 'film'],
            ['url' => '/image-converter.html', 'title' => 'Image Converter', 'desc' => 'Convert JPG, PNG, WEBP, and AVIF images.', 'icon' => 'image'],
            ['url' => '/video-metadata-viewer.html', 'title' => 'Metadata Viewer', 'desc' => 'Inspect real codecs, FPS, and bitrates via FFprobe.', 'icon' => 'file-search'],
        ] as $card)
            <a href="{{ url($card['url']) }}" class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-violet-400 dark:hover:border-violet-600 transition group">
                <div class="h-10 w-10 rounded-xl bg-violet-100 dark:bg-violet-950 text-violet-600 dark:text-violet-400 flex items-center justify-center mb-3">
                    <i data-lucide="{{ $card['icon'] }}" class="w-5 h-5"></i>
                </div>
                <h3 class="group-hover:text-violet-600 transition">{{ $card['title'] }}</h3>
                <p class="mt-2 mg-card-desc">{{ $card['desc'] }}</p>
            </a>
        @endforeach
    </div>
</section>

{{-- Homepage Showcase Sections (Akaria Innovations Suite) --}}
<div class="mt-14 bg-[#F7F8FC] dark:bg-slate-950 border-t border-[#E2E8F0] dark:border-slate-800/80 py-12 sm:py-16 space-y-14 sm:space-y-16">

    {{-- 1. How It Works (3 Equal Cards) --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                How Akaria Innovations Works
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
            <p class="font-medium">
                Download authorized media, edit images, or manage PDFs in three simple steps—right from your browser.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach([
                ['type' => 'step_copy', 'title' => '1. Paste URL or Select File', 'desc' => 'Paste an authorized media link above, or open Image Studio / PDF Studio and drop your local files.'],
                ['type' => 'step_paste', 'title' => '2. Preview & Customize', 'desc' => 'Inspect media formats, resize or adjust images, or reorder and edit PDF pages with live previews.'],
                ['type' => 'step_download', 'title' => '3. Process & Download', 'desc' => 'Click once to convert, merge, or download cleanly—with client-side privacy for images and PDFs.'],
            ] as $step)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-5 flex flex-col">
                    <div class="rounded-xl overflow-hidden mb-4">
                        <x-platform-illustration :type="$step['type']" platform="akaria" label="Akaria Innovations" />
                    </div>
                    <h3 class="text-center">{{ $step['title'] }}</h3>
                    <p class="mt-2 mg-card-desc text-center flex-1">{{ $step['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 2. Why Choose Akaria Innovations (2x2 Grid) --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                Why Choose Akaria Innovations?
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
            <p class="font-medium">
                One unified platform for media downloading, FFmpeg conversion, image editing, and PDF management.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-8 max-w-4xl mx-auto">
            @foreach([
                ['icon' => 'shield-check', 'title' => 'Client-Side Privacy', 'desc' => 'All 38 PDF tools and Image Studio run directly in your browser with zero server uploads or file history.'],
                ['icon' => 'zap', 'title' => 'Fast FFmpeg & WebAssembly', 'desc' => 'Powered by FFmpeg, PDF.js, pdf-lib, and Web Workers for responsive, reliable processing.'],
                ['icon' => 'smartphone', 'title' => 'Works on Every Device', 'desc' => 'Clean responsive interface across mobile phones, tablets, laptops, and desktop browsers.'],
                ['icon' => 'layers', 'title' => 'All-in-One Utility Suite', 'desc' => 'Switch seamlessly between Media Downloaders, Video/Audio Converters, Image Studio, and PDF Studio.'],
            ] as $item)
                <div class="text-center px-2">
                    <div class="mx-auto mb-2.5 h-10 w-10 rounded-xl bg-[#7C22F5]/10 text-[#7C22F5] flex items-center justify-center">
                        <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                    </div>
                    <h3 class="!text-[#7C22F5]">{{ $item['title'] }}</h3>
                    <p class="mt-2 mg-card-desc">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. Three Complete Studios (Alternating Feature Cards) --}}
    <section class="max-w-[1100px] mx-auto px-4 space-y-6">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                Explore Our Three Built-In Studios
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
        </div>

        {{-- Card 1: Media Downloader & FFmpeg Tools --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row items-center gap-6 sm:gap-8">
            <div class="flex-1 space-y-3 text-center md:text-left">
                <h3>Media Downloader &amp; FFmpeg Tools</h3>
                <p class="mg-card-desc">
                    Analyze authorized media links from Reddit, Vimeo, Dailymotion, Instagram, YouTube, and direct URLs. Convert videos, extract MP3 audio, compress clips, and inspect codecs with FFprobe.
                </p>
                <div class="pt-1 flex flex-wrap justify-center md:justify-start gap-4 text-xs font-semibold text-[#7C22F5]">
                    <a href="{{ url('/instagram-downloader.html') }}" class="hover:underline">Instagram Downloader →</a>
                    <a href="{{ url('/reddit-downloader.html') }}" class="hover:underline">Reddit Downloader →</a>
                    <a href="{{ url('/video-to-mp3.html') }}" class="hover:underline">Video to MP3 →</a>
                </div>
            </div>
            <div class="w-full md:w-[320px] shrink-0">
                <x-platform-illustration type="feat_video" platform="akaria" label="Media Downloader & FFmpeg" />
            </div>
        </div>

        {{-- Card 2: Image Studio --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row-reverse items-center gap-6 sm:gap-8">
            <div class="flex-1 space-y-3 text-center md:text-left">
                <h3>Image Studio — Convert, Resize &amp; Compress</h3>
                <p class="mg-card-desc">
                    Edit, crop, rotate, adjust, watermark, and convert images between JPG, PNG, WEBP, AVIF, BMP, and ICO with live Before &amp; After comparison and batch ZIP export—all locally in your browser.
                </p>
                <div class="pt-1 flex flex-wrap justify-center md:justify-start gap-4 text-xs font-semibold text-[#7C22F5]">
                    <a href="{{ url('/image-converter.html') }}" class="hover:underline">Open Image Studio →</a>
                    <a href="{{ url('/image-compressor.html') }}" class="hover:underline">Image Compressor →</a>
                </div>
            </div>
            <div class="w-full md:w-[320px] shrink-0">
                <x-platform-illustration type="feat_photo" platform="akaria" label="Image Studio" />
            </div>
        </div>

        {{-- Card 3: PDF Studio --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row items-center gap-6 sm:gap-8">
            <div class="flex-1 space-y-3 text-center md:text-left">
                <h3>PDF Studio — 38 Client-Side PDF Tools</h3>
                <p class="mg-card-desc">
                    Merge, split, organize, compress, crop, watermark, sign, redact, and convert PDFs to or from JPG, PNG, WEBP, and text privately in your browser with zero server uploads.
                </p>
                <div class="pt-1 flex flex-wrap justify-center md:justify-start gap-4 text-xs font-semibold text-[#7C22F5]">
                    <a href="{{ url('/pdf-tools') }}" class="hover:underline">All 38 PDF Tools →</a>
                    <a href="{{ url('/merge-pdf.html') }}" class="hover:underline">Merge PDF →</a>
                    <a href="{{ url('/compress-pdf.html') }}" class="hover:underline">Compress PDF →</a>
                </div>
            </div>
            <div class="w-full md:w-[320px] shrink-0">
                <x-platform-illustration type="feat_carousel" platform="akaria" label="PDF Studio" />
            </div>
        </div>
    </section>

    {{-- 4. Homepage FAQ --}}
    <section class="max-w-[1100px] mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2>
                Frequently Asked Questions
            </h2>
            <div class="w-20 h-0.5 bg-[#7C22F5]/30 mx-auto mt-3 mb-4 rounded-full"></div>
        </div>

        <div class="mt-6 max-w-4xl mx-auto space-y-5">
            @foreach([
                ['q' => 'Are Image Studio and PDF Studio really processed in my browser?', 'a' => 'Yes. All 38 PDF Studio tools and core Image Studio operations run locally using PDF.js, pdf-lib, Canvas, and Web Workers without uploading your files to a server.'],
                ['q' => 'How does the Media Downloader handle privacy and temporary files?', 'a' => 'We require no account login and keep zero permanent media archives. Any temporary server-side stream merging or FFmpeg fallback files expire automatically after ' . config('mediagrab.temp_retention_minutes', 30) . ' minutes.'],
                ['q' => 'Which platforms and formats are supported?', 'a' => 'We support authorized public downloads for Reddit, Vimeo, Dailymotion, Pinterest, YouTube, and direct MP4/WEBM/MP3/WAV URLs, plus transparent status notes for API-restricted platforms like Instagram and Facebook.'],
                ['q' => 'Where can I learn how to use each tool?', 'a' => 'Visit our Blog & Guides section for step-by-step tutorials covering all 66 functional tools across Media, Image, and PDF Studios.'],
            ] as $faq)
                <div class="border-b border-[#E2E8F0] dark:border-slate-800 pb-4 last:border-b-0">
                    <h4 class="!text-[#7C22F5]">{{ $faq['q'] }}</h4>
                    <p class="mt-2 mg-faq-answer">{{ $faq['a'] }}</p>
                </div>
            @endforeach

            <div class="pt-2 text-center flex flex-wrap justify-center gap-6">
                <a href="{{ route('blog.index') }}" class="text-sm font-bold text-[#7C22F5] hover:underline">Explore All 66 Tool Guides →</a>
                <a href="{{ url('/faq') }}" class="text-sm font-bold text-[#7C22F5] hover:underline">View Full FAQ →</a>
            </div>
        </div>
    </section>

</div>
@endsection
