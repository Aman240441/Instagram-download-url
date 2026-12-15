@extends('layouts.app')
@section('hideFooter', true)

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": "{{ $tool['name'] }}",
    "url": "{{ url('/' . $tool['slug'] . '.html') }}",
    "applicationCategory": "UtilitiesApplication",
    "operatingSystem": "All",
    "description": "{{ $tool['seo_description'] }}"
}
</script>
@endpush

@section('content')
<div id="mg-pdf-tool" data-pdf-mode="{{ $tool['mode'] }}" data-pdf-slug="{{ $tool['slug'] }}" data-default-img-fmt="{{ $tool['default_img_fmt'] ?? 'jpg' }}" data-default-editor-tool="{{ $tool['default_editor_tool'] ?? 'select' }}" class="bg-[#F7F8FC] dark:bg-slate-950 min-h-[calc(100vh-4rem)] py-6">
    <div class="max-w-[1520px] mx-auto px-4 sm:px-6 space-y-5">

        {{-- Initial Minimal iLovePDF-Inspired Upload Screen --}}
        @if(!in_array($tool['mode'], ['text_to_pdf', 'html_to_pdf'], true))
            <x-pdf-upload :tool="$tool" />
        @endif

        {{-- Text / HTML to PDF Direct Input Workspace --}}
        @if(in_array($tool['mode'], ['text_to_pdf', 'html_to_pdf'], true))
            <div class="text-center pt-6 pb-2">
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-[#101828] dark:text-white">{{ $tool['name'] }}</h1>
                <p class="mt-2.5 text-base sm:text-lg text-[#64748B] dark:text-slate-400 max-w-2xl mx-auto">{{ $tool['desc'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="text-sm font-bold text-[#101828] dark:text-white">
                        {{ $tool['mode'] === 'html_to_pdf' ? 'Paste HTML Markup or Upload .html File' : 'Paste Text / Markdown or Upload .txt File' }}
                    </label>
                    <input id="pdf-source-file" type="file" accept="{{ $tool['accept'] }}" class="text-xs">
                </div>
                <textarea id="pdf-source-text" rows="12" placeholder="{{ $tool['mode'] === 'html_to_pdf' ? '<h1>Invoice</h1><p>Generated locally in your browser.</p>' : 'Type or paste your document text here...' }}" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-[#F7F8FC] dark:bg-slate-800 p-4 text-sm font-mono"></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 text-xs">
                        <select id="pdf-text-page-size" class="rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 font-semibold">
                            <option value="a4">A4</option>
                            <option value="letter">Letter</option>
                            <option value="legal">Legal</option>
                        </select>
                        <input id="pdf-text-font-size" type="number" min="8" max="32" value="12" class="w-20 rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 font-semibold" title="Font Size">
                    </div>
                    <button type="button" id="pdf-text-export-btn" class="px-6 py-3 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-bold inline-flex items-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i> Convert &amp; Download PDF
                    </button>
                </div>
            </div>
        @endif

        {{-- 2-Column PDF Editing Workspace (70% Left / 30% Right) --}}
        <div id="pdf-workspace" class="hidden flex flex-col lg:flex-row items-start gap-5">

            {{-- LEFT WORKSPACE (70%) --}}
            <div class="w-full lg:w-[70%] space-y-4">
                {{-- Top File Summary & Controls Bar --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-3.5 shadow-xs flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 text-xs">
                        <span id="pdf-file-summary" class="font-bold text-[#101828] dark:text-white">—</span>
                        <span id="pdf-page-count-badge" class="px-2.5 py-0.5 rounded-full bg-[#7C22F5]/10 text-[#7C22F5] font-bold">0 pages</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @if($tool['multiple'] || $tool['mode'] === 'organize')
                            <button type="button" id="pdf-add-more-btn" class="px-3 py-1.5 rounded-xl bg-[#7C22F5]/10 text-[#7C22F5] font-semibold inline-flex items-center gap-1">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Files
                            </button>
                        @endif
                        @if($tool['mode'] === 'organize')
                            <button type="button" id="pdf-insert-blank-btn" class="px-2.5 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">+ Blank Page</button>
                            <button type="button" id="pdf-reverse-btn" class="px-2.5 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Reverse</button>
                            <button type="button" id="pdf-undo-btn" class="px-2 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Undo</button>
                            <button type="button" id="pdf-redo-btn" class="px-2 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Redo</button>
                        @endif
                        <button type="button" id="pdf-view-grid" class="px-2.5 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Grid</button>
                        <button type="button" id="pdf-view-list" class="px-2.5 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">List</button>
                        <button type="button" id="pdf-zoom-out" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center"><i data-lucide="zoom-out" class="w-3.5 h-3.5"></i></button>
                        <button type="button" id="pdf-zoom-in" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center"><i data-lucide="zoom-in" class="w-3.5 h-3.5"></i></button>
                        <button type="button" id="pdf-fullscreen-btn" class="h-8 w-8 rounded-xl border border-[#E2E8F0] dark:border-slate-700 flex items-center justify-center"><i data-lucide="maximize-2" class="w-3.5 h-3.5"></i></button>
                        <button type="button" id="pdf-clear-btn" class="px-2.5 py-1.5 rounded-xl border border-red-200 text-red-600 font-semibold">Clear</button>
                    </div>
                </div>

                {{-- Interactive Page Thumbnails Grid (Default for Organize/Split/Merge/Compress/Convert) --}}
                <div id="pdf-pages-stage" class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 shadow-xs min-h-[420px]">
                    <div id="pdf-pages-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4"></div>
                </div>

                {{-- Interactive Single-Page Canvas Editor (For Edit / Crop / Redact / Watermark / Page Numbers) --}}
                <div id="pdf-editor-stage" class="hidden bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 shadow-xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#E2E8F0] dark:border-slate-800">
                        <div id="pdf-editor-toolbar" class="flex flex-wrap items-center gap-1.5 text-xs">
                            <button type="button" data-ed-tool="select" class="pdf-ed-btn px-3 py-1.5 rounded-xl bg-[#7C22F5] text-white font-semibold">Select</button>
                            <button type="button" data-ed-tool="text" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Add Text</button>
                            <button type="button" data-ed-tool="image" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Add Image</button>
                            <button type="button" data-ed-tool="draw" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Draw</button>
                            <button type="button" data-ed-tool="highlight" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Highlight</button>
                            <button type="button" data-ed-tool="rect" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Rect</button>
                            <button type="button" data-ed-tool="circle" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Circle</button>
                            <button type="button" data-ed-tool="arrow" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Arrow</button>
                            <button type="button" data-ed-tool="sign" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-slate-700 font-semibold">Sign</button>
                            <button type="button" data-ed-tool="redact" class="pdf-ed-btn px-3 py-1.5 rounded-xl border border-red-200 text-red-600 font-semibold">Redact</button>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" id="pdf-ed-prev" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700">Prev</button>
                            <span id="pdf-ed-page-lbl" class="font-bold">1 / 1</span>
                            <button type="button" id="pdf-ed-next" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700">Next</button>
                            <button type="button" id="pdf-ed-undo" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700">Undo</button>
                        </div>
                    </div>

                    <div id="pdf-ed-canvas-wrap" class="relative overflow-auto bg-slate-100 dark:bg-slate-800 rounded-xl p-4 flex justify-center min-h-[460px]">
                        <div class="relative inline-block shadow-lg bg-white">
                            <canvas id="pdf-ed-bg-canvas" class="block"></canvas>
                            <canvas id="pdf-ed-draw-canvas" class="absolute inset-0 cursor-crosshair"></canvas>
                        </div>
                    </div>
                    <p class="text-[11px] text-[#64748B]">
                        Note: Adding text, highlights, shapes, or signatures overlays new PDF elements cleanly; existing embedded PDF text is preserved untouched unless permanently redacted.
                    </p>
                </div>

                {{-- Text Extraction Output Preview (for pdf-to-text) --}}
                <div id="pdf-text-output-wrap" class="hidden bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 shadow-xs">
                    <div class="text-xs font-bold mb-2">Extracted Text Preview</div>
                    <textarea id="pdf-text-output" rows="12" readonly class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-3 text-xs font-mono"></textarea>
                </div>

                {{-- PDF Info Output (for view-pdf-info) --}}
                <div id="pdf-info-output-wrap" class="hidden bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 shadow-xs">
                    <h3 class="text-sm font-bold mb-3">Document Information</h3>
                    <div id="pdf-info-table" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs"></div>
                </div>
            </div>

            {{-- RIGHT SETTINGS PANEL (30%) --}}
            <aside class="w-full lg:w-[30%] bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-[#101828] dark:text-white">{{ $tool['name'] }} Settings</h2>

                <div id="pdf-tool-options" class="space-y-3 text-xs"></div>

                <div id="pdf-summary-box" class="p-3.5 rounded-xl bg-[#F7F8FC] dark:bg-slate-800 border border-[#E2E8F0] dark:border-slate-700 text-xs space-y-1">
                    <div class="flex justify-between"><span class="text-[#64748B]">Original Size</span><span id="pdf-sum-orig" class="font-bold">—</span></div>
                    <div class="flex justify-between"><span class="text-[#64748B]">Output Estimate</span><span id="pdf-sum-est" class="font-bold text-[#7C22F5]">—</span></div>
                </div>

                <button type="button" id="pdf-process-btn" class="w-full py-3.5 px-5 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-bold shadow-sm transition inline-flex items-center justify-center gap-2 disabled:opacity-60">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span id="pdf-process-btn-text">{{ $tool['name'] }} &amp; Download</span>
                </button>

                <div id="pdf-status-box" class="hidden"></div>
            </aside>
        </div>

    </div>
</div>
@endsection
