@extends('layouts.app')

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": "Akaria Innovations PDF Studio",
    "url": "{{ url('/pdf-tools') }}",
    "applicationCategory": "UtilitiesApplication",
    "operatingSystem": "All",
    "description": @json($seoDescription)
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
        { "@@type": "ListItem", "position": 1, "name": "Home", "item": "{{ route('home') }}" },
        { "@@type": "ListItem", "position": 2, "name": "PDF Studio", "item": "{{ url('/pdf-tools') }}" }
    ]
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {
            "@@type": "Question",
            "name": "Are Akaria Innovations PDF tools free and client-side?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Yes. All 38 PDF Studio tools run directly in your browser using PDF.js, pdf-lib, and JSZip with zero server uploads and no account required."
            }
        },
        {
            "@@type": "Question",
            "name": "Which PDF operations are supported in PDF Studio?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "You can merge, split, organize, rotate, compress, resize, flatten, convert images (JPG, PNG, WEBP, AVIF) to PDF, export PDF pages to images or text, add watermarks, page numbers, signatures, redact, and unlock authorized PDFs."
            }
        },
        {
            "@@type": "Question",
            "name": "Are my PDF documents stored on any server?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "No. Your PDF files remain in local browser memory during processing and temporary Blob URLs are released automatically."
            }
        }
    ]
}
</script>
@endpush

@section('content')
<div class="bg-[#F7F8FC] dark:bg-slate-950 min-h-[calc(100vh-4rem)]">
    {{-- Subtle Lavender Hero --}}
    <section class="bg-gradient-to-b from-[#F3EEFF] via-[#F6F4FF] to-[#F7F8FC] dark:from-violet-950/30 dark:via-slate-950 dark:to-slate-950 pt-10 pb-8 px-4">
        <div class="max-w-[1520px] mx-auto text-center">
            <h1>
                All your PDF tools in one place
            </h1>
            <p class="mt-3 font-medium max-w-2xl mx-auto">
                Convert, organize, optimize and edit your PDFs easily and securely in your browser.
            </p>

            {{-- Category Filter Tabs --}}
            <div id="pdf-cat-tabs" class="mt-7 flex flex-wrap items-center justify-center gap-2">
                @foreach([
                    'all' => 'All Tools',
                    'organize' => 'Organize PDF',
                    'optimize' => 'Optimize PDF',
                    'convert' => 'Convert PDF',
                    'edit' => 'Edit PDF',
                    'security' => 'PDF Security',
                ] as $catKey => $catLabel)
                    <button type="button" data-pdf-cat="{{ $catKey }}" class="pdf-cat-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $catKey === 'all' ? 'bg-[#7C22F5] text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-[#64748B] dark:text-slate-300 border border-[#E2E8F0] dark:border-slate-800 hover:border-[#7C22F5]/40 hover:text-[#101828]' }}">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5-Column Tool Cards Grid --}}
    <section class="max-w-[1520px] mx-auto px-4 sm:px-6 pb-16">
        <div id="pdf-tools-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach($tools as $t)
                <a href="{{ url('/' . $t['slug'] . '.html') }}" data-tool-cat="{{ $t['category'] }}" class="pdf-tool-card group bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-4 sm:p-5 flex flex-col justify-between min-h-[176px] hover:border-[#7C22F5]/60 hover:shadow-md transition">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <x-pdf-icon :mode="$t['mode']" :color="$t['color']" :bg="$t['bg']" />
                            <i data-lucide="arrow-right" class="w-4 h-4 text-[#CBD5E1] group-hover:text-[#7C22F5] group-hover:translate-x-0.5 transition"></i>
                        </div>
                        <h4 class="mt-3.5 group-hover:text-[#7C22F5] transition">
                            {{ $t['name'] }}
                        </h4>
                        <p class="mt-1.5 mg-card-desc line-clamp-2">
                            {{ $t['desc'] }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-12 bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-6 sm:p-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h2 class="mb-2">Private Browser-Based PDF Studio</h2>
                    <p class="mg-card-desc">Akaria Innovations PDF Studio combines 38 fast online PDF utilities—from merging, splitting, and compressing PDFs to converting images, adding signatures, and permanent redaction—all processed locally in your browser without uploading documents to a server.</p>
                </div>
                <div>
                    <h2 class="mb-2">Frequently Asked Questions</h2>
                    <div class="space-y-3">
                        <div>
                            <h4 class="!text-[#7C22F5]">Are Akaria Innovations PDF tools free and client-side?</h4>
                            <p class="mg-faq-answer">Yes. All 38 PDF Studio tools run directly in your browser using PDF.js, pdf-lib, and JSZip with zero server uploads.</p>
                        </div>
                        <div>
                            <h4 class="!text-[#7C22F5]">Are my PDF documents stored on any server?</h4>
                            <p class="mg-faq-answer">No. Files stay in local browser memory and temporary Blob URLs are released automatically after download.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btns = document.querySelectorAll('.pdf-cat-btn');
    const cards = document.querySelectorAll('.pdf-tool-card');
    btns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const cat = btn.getAttribute('data-pdf-cat');
            btns.forEach((b) => {
                const act = b.getAttribute('data-pdf-cat') === cat;
                b.className = `pdf-cat-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition ${act ? 'bg-[#7C22F5] text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-[#64748B] dark:text-slate-300 border border-[#E2E8F0] dark:border-slate-800 hover:border-[#7C22F5]/40 hover:text-[#101828]'}`;
            });
            cards.forEach((c) => {
                const match = cat === 'all' || c.getAttribute('data-tool-cat') === cat;
                c.classList.toggle('hidden', !match);
            });
        });
    });
});
</script>
@endsection
