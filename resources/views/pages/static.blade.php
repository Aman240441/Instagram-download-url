@extends('layouts.app')

@if($pageSlug === 'faq')
@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {
            "@@type": "Question",
            "name": "How does this utility platform work?",
            "acceptedAnswer": { "@@type": "Answer", "text": "Paste any supported public or direct media URL, or open our Image Studio and PDF Studio tools. We validate URLs safely, retrieve authorized metadata, and process images and PDFs directly in your browser wherever supported." }
        },
        {
            "@@type": "Question",
            "name": "Why are some platforms marked Limited or Restricted?",
            "acceptedAnswer": { "@@type": "Answer", "text": "Akaria Innovations respects platform terms of service, authentication boundaries, and DRM. We never bypass login walls, CAPTCHAs, or private content restrictions." }
        },
        {
            "@@type": "Question",
            "name": "How long are temporary server files stored?",
            "acceptedAnswer": { "@@type": "Answer", "text": "Image Studio and PDF Studio run in your browser with zero server uploads. Temporary server fallback files are automatically deleted after 30 minutes." }
        }
    ]
}
</script>
@endpush
@endif

@section('content')
<section class="max-w-4xl mx-auto px-4 py-10">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-5 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
        @if($pageSlug === 'faq')
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Frequently Asked Questions</h1>
            <div>
                <h2 class="font-bold text-base text-slate-900 dark:text-white">How does this utility platform work?</h2>
                <p class="mt-1">Paste any supported public or direct media URL, or open our Image Studio and PDF Studio tools. We validate URLs safely, retrieve authorized metadata, and process images and PDFs directly in your browser wherever supported.</p>
            </div>
            <div>
                <h2 class="font-bold text-base text-slate-900 dark:text-white">Why are some platforms marked Limited or Restricted?</h2>
                <p class="mt-1">Akaria Innovations respects platform terms of service, authentication boundaries, and DRM. We never bypass login walls, CAPTCHAs, or private content restrictions.</p>
            </div>
            <div>
                <h2 class="font-bold text-base text-slate-900 dark:text-white">How long are temporary server files stored?</h2>
                <p class="mt-1">Image Studio and PDF Studio run in your browser with zero server uploads. For remote media merging or server fallback conversions, temporary files are automatically deleted after {{ config('mediagrab.temp_retention_minutes', 30) }} minutes.</p>
            </div>
        @elseif($pageSlug === 'about')
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">About Akaria Innovations</h1>
            <p>Built by <a href="https://akariainnovations.com" target="_blank" rel="noopener noreferrer" class="text-violet-600 font-semibold hover:underline">Akaria Innovations</a>, this all-in-one Media, Image, and PDF utility suite is engineered for speed, client-side privacy, and format transparency.</p>
            <p>Our platform combines authorized media stream analysis, browser-based FFmpeg.wasm processing, a full-featured Image Studio, and a 38-tool PDF Studio without requiring user accounts or permanent file storage.</p>
        @elseif($pageSlug === 'contact')
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Contact Akaria Innovations</h1>
            <p>For technical support, enterprise inquiries, or copyright notices, please reach out to our team at <span class="font-semibold text-slate-900 dark:text-white">info@akariainnovations.com</span> or visit <a href="https://akariainnovations.com" target="_blank" rel="noopener noreferrer" class="text-violet-600 font-semibold hover:underline">akariainnovations.com</a>.</p>
        @elseif($pageSlug === 'privacy-policy')
            @include('partials.privacy-policy-content')
        @elseif($pageSlug === 'terms-and-conditions')
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Terms and Conditions</h1>
            <p>By using this Akaria Innovations utility platform, you agree to download, convert, or edit only media and documents that you own, have created, or have explicit authorization from the rights holder to process.</p>
        @else
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Copyright &amp; DMCA Policy</h1>
            <p>Akaria Innovations respects intellectual property rights and does not host copyrighted media permanently. All temporary processing artifacts expire automatically. To report a concern, contact <span class="font-semibold text-slate-900 dark:text-white">info@akariainnovations.com</span>.</p>
        @endif
    </div>
</section>
@endsection
