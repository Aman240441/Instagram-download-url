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
<div id="mg-image-studio" class="bg-[#F7F8FC] dark:bg-slate-950 min-h-[calc(100vh-4rem)] py-6">
    <div class="max-w-[1520px] mx-auto px-4 sm:px-6 space-y-5">
        @php $guide = \App\Services\Blog\BlogRepository::findByToolPath('/' . $tool['slug']); @endphp

        {{-- Studio Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="h-11 w-11 rounded-2xl bg-[#7C22F5] text-white flex items-center justify-center shadow-sm shrink-0">
                    <i data-lucide="image" class="w-6 h-6"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#101828] dark:text-white tracking-tight">Image Studio</h1>
                    <p class="text-xs sm:text-sm text-[#64748B] dark:text-slate-400">Convert, resize, compress and edit your images.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-slate-900 border border-[#E2E8F0] dark:border-slate-800 text-xs font-semibold text-[#101828] dark:text-slate-200 shadow-2xs">
                    <i data-lucide="zap" class="w-3.5 h-3.5 text-[#7C22F5]"></i> Client-Side Processing
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-slate-900 border border-[#E2E8F0] dark:border-slate-800 text-xs font-semibold text-[#101828] dark:text-slate-200 shadow-2xs">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#16A34A]"></i> No Server Uploads
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-slate-900 border border-[#E2E8F0] dark:border-slate-800 text-xs font-semibold text-[#101828] dark:text-slate-200 shadow-2xs">
                    <i data-lucide="lock" class="w-3.5 h-3.5 text-[#7C22F5]"></i> 100% Private
                </span>
            </div>
        </div>

        {{-- Initial Upload Area (Collapses automatically once image(s) selected) --}}
        <div id="is-dropzone" class="bg-white dark:bg-slate-900 rounded-2xl border-2 border-dashed border-[#CBD5E1] dark:border-slate-700 p-8 sm:p-14 text-center shadow-xs transition">
            <input id="is-file-input" type="file" multiple accept="image/*,.svg,.bmp,.tiff,.tif,.ico,.heic,.heif,.avif,.webp" class="hidden">
            <div class="mx-auto h-14 w-14 rounded-2xl bg-[#7C22F5]/10 text-[#7C22F5] flex items-center justify-center mb-4">
                <i data-lucide="image" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-[#101828] dark:text-white">Drag &amp; drop images here, or paste from clipboard</h2>
            <p class="mt-1.5 text-xs sm:text-sm text-[#64748B] dark:text-slate-400">
                Supports JPG, JPEG, PNG, WEBP, AVIF, BMP, GIF, TIFF, ICO, HEIC/HEIF &amp; SVG rasterization • Multiple selection supported
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                <button type="button" id="is-choose-btn" class="px-6 py-2.5 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-semibold shadow-sm transition inline-flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Choose Images
                </button>
                <button type="button" id="is-paste-btn" class="px-5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-[#E2E8F0] dark:border-slate-700 text-sm font-semibold text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition inline-flex items-center gap-2">
                    <i data-lucide="clipboard-paste" class="w-4 h-4"></i> Paste Image
                </button>
            </div>
        </div>

        {{-- Main 2-Column Studio Workspace (Hidden until image selected) --}}
        <div id="is-workspace" class="hidden flex flex-col lg:flex-row items-start gap-5">

            {{-- LEFT WORKSPACE (65%) --}}
            <div class="w-full lg:w-[65%] space-y-4">

                {{-- Compact File Toolbar --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-3.5 shadow-xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img id="is-active-thumb" src="" alt="" class="h-11 w-14 rounded-xl object-cover border border-[#E2E8F0] dark:border-slate-700 bg-slate-100 dark:bg-slate-800 shrink-0">
                            <div class="min-w-0">
                                <div id="is-active-name" class="text-sm font-bold text-[#101828] dark:text-white truncate">—</div>
                                <div id="is-active-meta" class="text-xs text-[#64748B] dark:text-slate-400 truncate">—</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="is-add-more-btn" class="px-3 py-1.5 rounded-xl border border-[#7C22F5]/30 bg-[#7C22F5]/5 text-[#7C22F5] hover:bg-[#7C22F5]/10 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Images
                            </button>
                            <button type="button" id="is-replace-btn" class="px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 text-xs font-semibold text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 inline-flex items-center gap-1.5 transition">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Replace
                            </button>
                            <button type="button" id="is-remove-btn" class="px-3 py-1.5 rounded-xl border border-red-200 dark:border-red-900/60 text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 inline-flex items-center gap-1.5 transition">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Remove
                            </button>
                        </div>
                    </div>

                    {{-- Multi-Image Batch Strip (Shown when >1 image) --}}
                    <div id="is-batch-strip" class="hidden pt-2 border-t border-[#E2E8F0] dark:border-slate-800 flex items-center gap-2 overflow-x-auto pb-1"></div>
                </div>

                {{-- Editing Workspace Card --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 shadow-xs space-y-3.5">

                    {{-- Editing Toolbar --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5" id="is-edit-toolbar">
                            <button type="button" data-tool="edit" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 bg-[#7C22F5] text-white transition">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                            </button>
                            <button type="button" data-tool="crop" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="crop" class="w-3.5 h-3.5"></i> Crop
                            </button>
                            <button type="button" data-tool="rotate" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="rotate-cw" class="w-3.5 h-3.5"></i> Rotate
                            </button>
                            <button type="button" data-tool="flip" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="flip-horizontal" class="w-3.5 h-3.5"></i> Flip
                            </button>
                            <button type="button" data-tool="adjust" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i> Adjust
                            </button>
                            <button type="button" data-tool="filters" class="is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="sparkle" class="w-3.5 h-3.5"></i> Filters
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button type="button" id="is-undo-btn" title="Undo" disabled class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center text-[#64748B] hover:text-[#101828] disabled:opacity-40 transition">
                                <i data-lucide="undo-2" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="is-redo-btn" title="Redo" disabled class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center text-[#64748B] hover:text-[#101828] disabled:opacity-40 transition">
                                <i data-lucide="redo-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Contextual Sub-Toolbar (Crop / Rotate / Flip / Filters) --}}
                    <div id="is-subtoolbar" class="hidden rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-[#E2E8F0] dark:border-slate-700 p-2.5 flex flex-wrap items-center justify-between gap-2 text-xs"></div>

                    {{-- Large Image Preview Stage --}}
                    <div id="is-preview-stage" class="relative rounded-2xl mg-checkerboard border border-[#E2E8F0] dark:border-slate-800 overflow-hidden flex items-center justify-center min-h-[320px] sm:min-h-[430px] max-h-[560px]">
                        <img id="is-preview-img" src="" alt="Preview" class="max-h-[540px] max-w-full object-contain transition-transform duration-150 select-none">

                        {{-- Before/After Comparison Overlay --}}
                        <div id="is-compare-wrap" class="hidden absolute inset-0 flex items-center justify-center overflow-hidden">
                            <img id="is-compare-orig" src="" alt="Original" class="max-h-[540px] max-w-full object-contain select-none">
                            <div id="is-compare-clip" class="absolute inset-0 flex items-center justify-center overflow-hidden" style="clip-path: inset(0 0 0 50%);">
                                <img id="is-compare-conv" src="" alt="Converted" class="max-h-[540px] max-w-full object-contain select-none">
                            </div>
                            <input id="is-compare-slider" type="range" min="0" max="100" value="50" class="absolute inset-x-4 bottom-3 z-20 accent-[#7C22F5] cursor-ew-resize">
                            <span class="absolute top-3 left-3 px-2 py-0.5 rounded bg-black/70 text-white text-[10px] font-bold">ORIGINAL</span>
                            <span class="absolute top-3 right-3 px-2 py-0.5 rounded bg-[#7C22F5] text-white text-[10px] font-bold">CONVERTED</span>
                        </div>

                        {{-- Interactive Crop Overlay --}}
                        <div id="is-crop-overlay" class="hidden absolute inset-0 bg-black/45 z-20 flex items-center justify-center">
                            <div id="is-crop-box" class="relative border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] cursor-move" style="width: 70%; height: 70%;">
                                <div data-handle="nw" class="is-crop-handle absolute -top-1.5 -left-1.5 w-3.5 h-3.5 bg-white border-2 border-[#7C22F5] rounded-full cursor-nwse-resize"></div>
                                <div data-handle="ne" class="is-crop-handle absolute -top-1.5 -right-1.5 w-3.5 h-3.5 bg-white border-2 border-[#7C22F5] rounded-full cursor-nesw-resize"></div>
                                <div data-handle="sw" class="is-crop-handle absolute -bottom-1.5 -left-1.5 w-3.5 h-3.5 bg-white border-2 border-[#7C22F5] rounded-full cursor-nesw-resize"></div>
                                <div data-handle="se" class="is-crop-handle absolute -bottom-1.5 -right-1.5 w-3.5 h-3.5 bg-white border-2 border-[#7C22F5] rounded-full cursor-nwse-resize"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom Preview Controls --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="inline-flex rounded-xl border border-[#E2E8F0] dark:border-slate-700 p-0.5 bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                            <button type="button" data-view="original" class="is-view-tab px-3 py-1.5 rounded-lg text-[#64748B] hover:text-[#101828]">Original</button>
                            <button type="button" data-view="converted" class="is-view-tab px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 text-[#7C22F5] shadow-2xs">Converted</button>
                            <button type="button" data-view="compare" class="is-view-tab px-3 py-1.5 rounded-lg text-[#64748B] hover:text-[#101828]">Before &amp; After</button>
                        </div>

                        <div class="flex items-center gap-1.5 text-xs font-semibold text-[#101828] dark:text-slate-200">
                            <button type="button" id="is-zoom-out" title="Zoom Out" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i data-lucide="zoom-out" class="w-4 h-4"></i>
                            </button>
                            <span id="is-zoom-label" class="min-w-[46px] text-center">100%</span>
                            <button type="button" id="is-zoom-in" title="Zoom In" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i data-lucide="zoom-in" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="is-zoom-fit" title="Fit to Screen" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i data-lucide="scan" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="is-fullscreen-btn" title="Fullscreen" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i data-lucide="maximize-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Conversion Summary & Convert/Download CTA --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-[#7C22F5] flex items-center justify-center shrink-0">
                                <i data-lucide="image" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748B]">Original Image</div>
                                <div id="is-sum-orig-size" class="text-base font-extrabold text-[#101828] dark:text-white">—</div>
                                <div id="is-sum-orig-meta" class="text-[11px] text-[#64748B]">—</div>
                            </div>
                        </div>

                        <i data-lucide="arrow-right" class="hidden sm:block w-5 h-5 text-[#64748B]"></i>

                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-xl bg-[#7C22F5]/10 text-[#7C22F5] flex items-center justify-center shrink-0">
                                <i data-lucide="image" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div id="is-sum-out-label" class="text-[11px] font-semibold text-[#64748B]">Output (Estimated)</div>
                                <div id="is-sum-out-size" class="text-base font-extrabold text-[#101828] dark:text-white">—</div>
                                <div id="is-sum-out-meta" class="text-[11px] text-[#64748B]">—</div>
                            </div>
                        </div>

                        <div id="is-sum-badge" class="px-3.5 py-2 rounded-xl bg-[#16A34A]/10 text-[#16A34A] text-xs font-bold inline-flex items-center gap-1.5 self-start sm:self-center">
                            <i data-lucide="arrow-down" class="w-4 h-4"></i>
                            <span id="is-sum-reduction">Calculating...</span>
                        </div>
                    </div>

                    <button type="button" id="is-convert-btn" class="w-full py-3.5 px-6 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm sm:text-base font-bold shadow-sm transition inline-flex items-center justify-center gap-2 disabled:opacity-60">
                        <i data-lucide="download" class="w-5 h-5"></i>
                        <span id="is-convert-btn-text">Convert &amp; Download</span>
                    </button>

                    <div id="is-status" class="hidden"></div>
                </div>
            </div>

            {{-- RIGHT SETTINGS PANEL (35%) --}}
            <aside class="w-full lg:w-[35%] bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 sm:p-5 shadow-xs space-y-4">

                {{-- 4 Top Settings Tabs --}}
                <div class="grid grid-cols-4 gap-1 p-1 rounded-xl bg-[#F7F8FC] dark:bg-slate-800 border border-[#E2E8F0] dark:border-slate-700 text-xs font-semibold">
                    <button type="button" data-panel-tab="convert" class="is-panel-tab py-2 rounded-lg flex flex-col items-center gap-1 bg-[#7C22F5] text-white transition">
                        <i data-lucide="arrow-left-right" class="w-4 h-4"></i> Convert
                    </button>
                    <button type="button" data-panel-tab="resize" class="is-panel-tab py-2 rounded-lg flex flex-col items-center gap-1 text-[#64748B] hover:text-[#101828] dark:hover:text-white transition">
                        <i data-lucide="crop" class="w-4 h-4"></i> Resize
                    </button>
                    <button type="button" data-panel-tab="compress" class="is-panel-tab py-2 rounded-lg flex flex-col items-center gap-1 text-[#64748B] hover:text-[#101828] dark:hover:text-white transition">
                        <i data-lucide="layers" class="w-4 h-4"></i> Compress
                    </button>
                    <button type="button" data-panel-tab="more" class="is-panel-tab py-2 rounded-lg flex flex-col items-center gap-1 text-[#64748B] hover:text-[#101828] dark:hover:text-white transition">
                        <i data-lucide="layout-grid" class="w-4 h-4"></i> More
                    </button>
                </div>

                {{-- Core Settings (Format, Dimensions, Resize Mode, Quality) --}}
                <div id="is-core-settings" class="space-y-4">
                    {{-- Output Format --}}
                    <div id="is-sec-format">
                        <label class="block text-xs font-bold text-[#101828] dark:text-white mb-1.5">Output Format</label>
                        <select id="is-format" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm font-bold text-[#101828] dark:text-white">
                            @foreach(['webp' => 'WEBP', 'png' => 'PNG', 'jpg' => 'JPG', 'jpeg' => 'JPEG', 'avif' => 'AVIF', 'bmp' => 'BMP', 'ico' => 'ICO', 'tiff' => 'TIFF', 'gif' => 'GIF'] as $val => $lbl)
                                <option value="{{ $val }}" {{ $val === ($tool['default_format'] ?: 'webp') ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Dimensions --}}
                    <div id="is-sec-dimensions" class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-[#101828] dark:text-white">Dimensions</label>
                            <div class="flex items-center gap-1.5">
                                <select id="is-unit" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1 text-xs font-semibold">
                                    <option value="px">Pixels (px)</option>
                                    <option value="%">Percent (%)</option>
                                    <option value="in">Inches (in)</option>
                                    <option value="cm">Centimeters (cm)</option>
                                    <option value="mm">Millimeters (mm)</option>
                                </select>
                                <button type="button" id="is-reset-dims" class="text-[11px] font-semibold text-[#7C22F5] hover:underline">Reset</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-2">
                            <div>
                                <span class="block text-[11px] text-[#64748B] mb-1">Width</span>
                                <input id="is-width" type="number" step="any" min="1" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm font-semibold">
                            </div>
                            <button type="button" id="is-lock-ratio" aria-pressed="true" title="Lock aspect ratio" class="h-9 w-9 rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-[#7C22F5]/10 text-[#7C22F5] flex items-center justify-center mb-0.5">
                                <i data-lucide="link" class="w-4 h-4"></i>
                            </button>
                            <div>
                                <span class="block text-[11px] text-[#64748B] mb-1">Height</span>
                                <input id="is-height" type="number" step="any" min="1" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm font-semibold">
                            </div>
                        </div>

                        <div id="is-dpi-wrap" class="hidden flex items-center justify-between gap-2 text-xs">
                            <span class="text-[#64748B]">Print Resolution (DPI / PPI)</span>
                            <input id="is-dpi" type="number" min="72" max="1200" value="96" class="w-24 rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-[#101828] dark:text-slate-300 cursor-pointer">
                            <input id="is-lock-checkbox" type="checkbox" checked class="rounded accent-[#7C22F5]">
                            <span>Maintain aspect ratio <span id="is-orig-ratio" class="text-[#64748B]"></span></span>
                        </label>
                    </div>

                    {{-- Resize Mode --}}
                    <div id="is-sec-resize-mode">
                        <label class="block text-xs font-bold text-[#101828] dark:text-white mb-1.5">Resize Mode</label>
                        <select id="is-resize-mode" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm font-medium">
                            <option value="fit">Fit within dimensions</option>
                            <option value="fill">Fill and crop</option>
                            <option value="stretch">Stretch to exact dimensions</option>
                            <option value="contain_pad">Contain with padding</option>
                            <option value="no_enlarge">Resize without enlargement</option>
                            <option value="original">Original size</option>
                        </select>
                        <p id="is-resize-warn" class="hidden mt-1 text-[11px] text-amber-600 dark:text-amber-400"></p>
                    </div>

                    {{-- Image Quality --}}
                    <div id="is-sec-quality" class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#101828] dark:text-white">Image Quality</label>
                            <div class="flex items-center gap-1">
                                <input id="is-quality-num" type="number" min="1" max="100" value="{{ $tool['operation'] === 'compress_image' ? 75 : 90 }}" class="w-14 rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-0.5 text-xs font-bold text-[#7C22F5] text-right">
                                <span class="text-xs font-bold text-[#7C22F5]">%</span>
                            </div>
                        </div>
                        <input id="is-quality" type="range" min="1" max="100" value="{{ $tool['operation'] === 'compress_image' ? 75 : 90 }}" class="w-full accent-[#7C22F5]">
                        <p id="is-quality-note" class="hidden text-[11px] text-[#64748B]">Lossless format — quality slider is disabled.</p>
                    </div>
                </div>

                {{-- 7 Collapsed-by-Default Accordions --}}
                <div class="space-y-2 pt-2 border-t border-[#E2E8F0] dark:border-slate-800">

                    {{-- 1. Size Presets --}}
                    <details class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="monitor" class="w-4 h-4 text-[#64748B]"></i> Size Presets</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-1 space-y-2.5 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <select id="is-preset-category" class="w-full rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-semibold">
                                <option value="website">Website Images</option>
                                <option value="instagram">Instagram</option>
                                <option value="facebook">Facebook</option>
                                <option value="youtube">YouTube</option>
                                <option value="pinterest">Pinterest</option>
                                <option value="og">Open Graph</option>
                                <option value="icons">Icons &amp; Thumbnails</option>
                            </select>
                            <div id="is-preset-list" class="flex flex-wrap gap-1.5"></div>
                        </div>
                    </details>

                    {{-- 2. Compression (Target File Size) --}}
                    <details id="is-acc-target-size" class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="minimize-2" class="w-4 h-4 text-[#64748B]"></i> Compression (Target File Size)</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2.5 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <div class="flex gap-2">
                                <input id="is-target-kb" type="number" min="5" placeholder="Target size" class="flex-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                                <select id="is-target-unit" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1.5 font-semibold">
                                    <option value="KB">KB</option>
                                    <option value="MB">MB</option>
                                </select>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach([['20 KB',20],['50 KB',50],['100 KB',100],['200 KB',200],['500 KB',500],['1 MB',1024],['2 MB',2048]] as [$lbl,$kb])
                                    <button type="button" data-target-kb="{{ $kb }}" class="is-target-preset px-2 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 hover:border-[#7C22F5]">{{ $lbl }}</button>
                                @endforeach
                            </div>
                        </div>
                    </details>

                    {{-- 3. Image Adjustments --}}
                    <details id="is-acc-adjust" class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="sliders-horizontal" class="w-4 h-4 text-[#64748B]"></i> Image Adjustments</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            @foreach([
                                ['brightness', 'Brightness', 0, 200, 100, '%'],
                                ['contrast', 'Contrast', 0, 200, 100, '%'],
                                ['saturate', 'Saturation', 0, 200, 100, '%'],
                                ['exposure', 'Exposure', 50, 150, 100, '%'],
                                ['sharpness', 'Sharpness', 0, 100, 0, '%'],
                                ['blur', 'Blur', 0, 10, 0, 'px'],
                                ['hue', 'Hue', -180, 180, 0, '°'],
                                ['opacity', 'Opacity', 10, 100, 100, '%'],
                            ] as [$key, $lbl, $min, $max, $def, $unit])
                                <div>
                                    <div class="flex justify-between text-[11px]"><span>{{ $lbl }}</span><span id="is-adj-{{ $key }}-val">{{ $def }}{{ $unit }}</span></div>
                                    <input type="range" data-adj="{{ $key }}" data-unit="{{ $unit }}" data-default="{{ $def }}" min="{{ $min }}" max="{{ $max }}" value="{{ $def }}" class="is-adj-slider w-full accent-[#7C22F5]">
                                </div>
                            @endforeach
                            <button type="button" id="is-reset-adj" class="text-[11px] font-semibold text-[#7C22F5] hover:underline">Reset Adjustments</button>
                        </div>
                    </details>

                    {{-- 4. Background & Transparency --}}
                    <details class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="palette" class="w-4 h-4 text-[#64748B]"></i> Background &amp; Transparency</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2.5 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <select id="is-bg-mode" class="w-full rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                                <option value="preserve">Preserve transparency</option>
                                <option value="transparent">Transparent background</option>
                                <option value="white">White background</option>
                                <option value="black">Black background</option>
                                <option value="custom">Custom background color</option>
                            </select>
                            <div id="is-bg-custom-wrap" class="hidden flex items-center justify-between">
                                <span>Color</span>
                                <input id="is-bg-color" type="color" value="#ffffff" class="h-7 w-16 rounded border border-[#E2E8F0]">
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Padding (px)</span>
                                <input id="is-padding" type="number" min="0" max="300" value="0" class="w-20 rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1 text-right">
                            </div>
                        </div>
                    </details>

                    {{-- 5. Watermark --}}
                    <details class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="copyright" class="w-4 h-4 text-[#64748B]"></i> Watermark</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2.5 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <label class="inline-flex items-center gap-2 font-semibold">
                                <input id="is-wm-enabled" type="checkbox" class="accent-[#7C22F5]"> Enable Watermark
                            </label>
                            <input id="is-wm-text" type="text" placeholder="Watermark text..." class="w-full rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                            <div class="grid grid-cols-2 gap-2">
                                <select id="is-wm-pos" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1.5">
                                    <option value="br">Bottom Right</option>
                                    <option value="bl">Bottom Left</option>
                                    <option value="tr">Top Right</option>
                                    <option value="tl">Top Left</option>
                                    <option value="center">Center</option>
                                </select>
                                <input id="is-wm-color" type="color" value="#ffffff" class="h-8 w-full rounded border border-[#E2E8F0]">
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-[11px]">
                                <div><span>Size</span><input id="is-wm-size" type="number" min="10" max="160" value="28" class="w-full rounded border border-[#E2E8F0] dark:border-slate-700 px-1.5 py-1"></div>
                                <div><span>Opacity %</span><input id="is-wm-opacity" type="number" min="10" max="100" value="60" class="w-full rounded border border-[#E2E8F0] dark:border-slate-700 px-1.5 py-1"></div>
                                <div><span>Rotate °</span><input id="is-wm-rotate" type="number" min="-180" max="180" value="0" class="w-full rounded border border-[#E2E8F0] dark:border-slate-700 px-1.5 py-1"></div>
                            </div>
                            <div>
                                <span class="block text-[11px] mb-1">Or Image Watermark</span>
                                <input id="is-wm-image" type="file" accept="image/*" class="text-[11px] w-full">
                            </div>
                        </div>
                    </details>

                    {{-- 6. Metadata (EXIF) --}}
                    <details class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="info" class="w-4 h-4 text-[#64748B]"></i> Metadata (EXIF)</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <select id="is-meta-mode" class="w-full rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                                <option value="strip_all">Remove all EXIF &amp; GPS metadata (Default)</option>
                                <option value="strip_gps">Remove GPS location only</option>
                                <option value="preserve">Preserve supported metadata</option>
                            </select>
                            <div id="is-meta-viewer" class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800 text-[11px] text-[#64748B]">Select an image to view file metadata.</div>
                        </div>
                    </details>

                    {{-- 7. File Naming --}}
                    <details class="group rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900">
                        <summary class="px-3.5 py-2.5 flex items-center justify-between cursor-pointer text-xs font-bold text-[#101828] dark:text-white list-none">
                            <span class="inline-flex items-center gap-2"><i data-lucide="type" class="w-4 h-4 text-[#64748B]"></i> File Naming</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B] group-open:rotate-180 transition"></i>
                        </summary>
                        <div class="px-3.5 pb-3.5 pt-2 space-y-2 text-xs border-t border-[#E2E8F0] dark:border-slate-800">
                            <input id="is-name-custom" type="text" placeholder="Custom filename (optional)" class="w-full rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                            <div class="grid grid-cols-2 gap-2">
                                <input id="is-name-prefix" type="text" placeholder="Prefix_" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                                <input id="is-name-suffix" type="text" placeholder="_suffix" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                            </div>
                            <label class="inline-flex items-center gap-2 text-[11px]">
                                <input id="is-name-batch-num" type="checkbox" checked class="accent-[#7C22F5]"> Add batch numbering (_01, _02)
                            </label>
                        </div>
                    </details>
                </div>

            </aside>
        </div>

        @if($guide)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs sm:text-sm text-[#64748B] dark:text-slate-400">
                    <span class="font-bold text-[#101828] dark:text-white">Tutorial:</span> {{ $guide['title'] }}
                </div>
                <a href="{{ route('blog.show', ['slug' => $guide['slug']]) }}" class="shrink-0 px-4 py-2 rounded-xl bg-[#7C22F5]/10 text-[#7C22F5] hover:bg-[#7C22F5] hover:text-white text-xs font-bold transition">Read Complete Guide →</a>
            </div>
        @endif

        <section class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs sm:text-sm text-[#64748B] dark:text-slate-400">
                <div>
                    <h2 class="text-base font-bold text-[#101828] dark:text-white mb-1.5">About {{ $tool['title'] }}</h2>
                    <p class="mg-card-desc">{{ $tool['description'] }} All core editing, cropping, resizing, and format conversions run privately in your browser using Canvas and Web Workers.</p>
                    <div class="mt-4 space-y-2">
                        <h4 class="!text-[#7C22F5]">Does {{ $tool['title'] }} upload my images to a server?</h4>
                        <p class="mg-faq-answer">No. Core conversions (JPG, PNG, WEBP, AVIF, BMP, ICO), resizing, cropping, and compression run locally in your browser.</p>
                    </div>
                </div>
                <div>
                    <h2 class="text-base font-bold text-[#101828] dark:text-white mb-1.5">Related Image Tools</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($allTools as $item)
                            @if(in_array($item['operation'], ['convert_image', 'compress_image'], true))
                                <a href="{{ url('/' . $item['slug'] . '.html') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium border {{ $item['slug'] === $tool['slug'] ? 'bg-[#7C22F5] text-white border-[#7C22F5]' : 'border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:border-[#7C22F5]' }}">
                                    {{ $item['title'] }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
