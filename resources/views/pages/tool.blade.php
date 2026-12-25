@extends('layouts.app')

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": @json($tool['title']),
    "url": "{{ url('/' . $tool['slug'] . '.html') }}",
    "applicationCategory": "MultimediaApplication",
    "operatingSystem": "All",
    "description": @json($tool['seo_description'])
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
        { "@@type": "ListItem", "position": 1, "name": "Home", "item": "{{ route('home') }}" },
        { "@@type": "ListItem", "position": 2, "name": @json($tool['title']), "item": "{{ url('/' . $tool['slug'] . '.html') }}" }
    ]
}
</script>
@endpush

@section('content')
<section class="max-w-4xl mx-auto px-4 py-10">
    <nav class="text-xs text-slate-500 dark:text-slate-400 mb-4 flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:text-violet-600">Home</a>
        <span>/</span>
        <a href="{{ route('home') }}#media-tools" class="hover:text-violet-600">Media Tools</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200 font-medium">{{ $tool['title'] }}</span>
    </nav>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ $tool['title'] }}</h1>
        <p class="mt-2 font-medium">{{ $tool['description'] }}</p>

        @if($tool['mode'] === 'url_redirect')
            <div class="mt-6 p-5 rounded-xl bg-violet-50 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800">
                <p class="text-sm text-violet-900 dark:text-violet-200 mb-3">Paste any supported media URL on the main downloader to preview and download its authorized thumbnail.</p>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold">Go to Downloader</a>
            </div>
        @else
            <form id="mg-tool-form" data-mode="{{ $tool['mode'] }}" class="mt-6 space-y-5" enctype="multipart/form-data">
                @if($tool['mode'] !== 'inspect')
                    <input type="hidden" name="operation" value="{{ $tool['operation'] }}">
                @endif

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Select Video / Media File</label>
                    <input type="file" name="file" accept="{{ $tool['accept'] }}" required class="block w-full text-sm text-slate-600 dark:text-slate-300 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 dark:file:bg-violet-950 dark:file:text-violet-300 border border-slate-200 dark:border-slate-700 rounded-xl p-2">
                </div>

                @if($tool['mode'] === 'video_audio_edit')
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Audio Action</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-violet-500 transition">
                                    <input type="radio" name="audio_action" value="remove_audio" checked class="mt-1 accent-violet-600">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-900 dark:text-white">Remove Audio (Mute Video)</span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">Strip the existing audio track cleanly without re-encoding video.</span>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-violet-500 transition">
                                    <input type="radio" name="audio_action" value="replace_audio" class="mt-1 accent-violet-600">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-900 dark:text-white">Add / Replace Audio</span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">Upload an MP3, M4A, WAV, or AAC track to add or replace video audio.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="mg-audio-file-wrap" class="hidden">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Select Audio File to Add</label>
                            <input type="file" name="audio_file" accept="audio/*,.mp3,.m4a,.wav,.aac,.flac,.ogg,.opus" class="block w-full text-sm text-slate-600 dark:text-slate-300 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 dark:file:bg-violet-950 dark:file:text-violet-300 border border-slate-200 dark:border-slate-700 rounded-xl p-2">
                        </div>
                    </div>
                @endif

                @if(!empty($tool['formats']))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Target Format</label>
                            <select name="target_format" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                                @foreach($tool['formats'] as $fmt)
                                    <option value="{{ $fmt }}" {{ $fmt === $tool['default_format'] ? 'selected' : '' }}>{{ strtoupper($fmt) }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if(in_array($tool['operation'], ['extract_audio', 'convert_audio', 'compress_audio'], true))
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Bitrate (kbps)</label>
                                <select name="bitrate_kbps" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                                    <option value="192">192 kbps (Standard)</option>
                                    <option value="320">320 kbps</option>
                                    <option value="256">256 kbps</option>
                                    <option value="128">128 kbps</option>
                                    <option value="96">96 kbps (Compressed)</option>
                                </select>
                            </div>
                        @elseif($tool['operation'] === 'compress_video')
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Compression Level (CRF)</label>
                                <select name="crf" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                                    <option value="26">Balanced (CRF 26)</option>
                                    <option value="28">High Compression (CRF 28)</option>
                                    <option value="32">Maximum Compression (CRF 32)</option>
                                </select>
                            </div>
                        @elseif(in_array($tool['operation'], ['convert_image', 'compress_image'], true))
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Image Quality</label>
                                <select name="quality" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                                    <option value="90">High (90%)</option>
                                    <option value="75">Balanced (75%)</option>
                                    <option value="60">Small Size (60%)</option>
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <button type="submit" class="px-6 py-3 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold transition">
                    {{ $tool['mode'] === 'inspect' ? 'Inspect Media Metadata' : 'Process & Convert File' }}
                </button>
            </form>

            <div id="mg-tool-progress" class="mt-5 hidden"></div>
            <div id="mg-tool-inspect-result" class="mt-5 hidden"></div>
        @endif
    </div>

    <div class="mt-8">
        @php $guide = \App\Services\Blog\BlogRepository::findByToolPath('/' . $tool['slug']); @endphp
        @if($guide)
            <div class="mb-6 p-4 rounded-2xl bg-violet-50 dark:bg-violet-950/30 border border-violet-200 dark:border-violet-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs sm:text-sm text-slate-700 dark:text-slate-300">
                    <span class="font-bold text-slate-900 dark:text-white">Need help?</span> Read our complete guide: <strong>{{ $guide['title'] }}</strong>
                </div>
                <a href="{{ route('blog.show', ['slug' => $guide['slug']]) }}" class="shrink-0 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold">Read Guide →</a>
            </div>
        @endif
        <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-3">All Media Tools</h2>
        <div class="flex flex-wrap gap-2">
            @foreach($allTools as $item)
                <a href="{{ url('/' . $item['slug'] . '.html') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium border {{ $item['slug'] === $tool['slug'] ? 'bg-violet-600 text-white border-violet-600' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:border-violet-400' }}">
                    {{ $item['title'] }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="mt-8 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs sm:text-sm text-slate-600 dark:text-slate-400">
        <div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-2">How {{ $tool['title'] }} Works</h2>
            <p class="mg-card-desc">{{ $tool['description'] }} Compatible files are processed directly in your browser using FFmpeg.wasm Web Workers when memory permits, with automatic temporary server FFmpeg fallback for oversized files.</p>
        </div>
        <div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-2">Privacy &amp; Format Support</h2>
            <p class="mg-card-desc">Zero permanent media storage. Temporary server fallback files expire automatically within {{ config('mediagrab.temp_retention_minutes', 30) }} minutes. @if(!empty($tool['formats'])) Supported outputs: {{ strtoupper(implode(', ', $tool['formats'])) }}. @endif</p>
        </div>
    </div>
</section>
@endsection
