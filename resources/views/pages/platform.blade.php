@extends('layouts.app')

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": @json($page['h1']),
    "url": "{{ url('/' . $page['slug'] . '.html') }}",
    "applicationCategory": "MultimediaApplication",
    "operatingSystem": "All",
    "description": @json($page['seo_description'])
}
</script>
@if(!empty($landing['faqs']))
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        @foreach($landing['faqs'] as $idx => $faq)
        {
            "@@type": "Question",
            "name": @json($faq['q']),
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": @json($faq['a'])
            }
        }@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')
{{-- Existing Hero Section (Unchanged Structure & Downloader Functionality) --}}
@include('partials.downloader-hero', [
    'heroTitle' => $page['h1'],
    'heroSubtitle' => $page['seo_description'],
])

@php $guide = \App\Services\Blog\BlogRepository::findByToolPath('/' . $page['slug']); @endphp
@include('partials.platform-landing-sections', [
    'landing' => $landing,
    'platformSlug' => $page['platform_slug'],
    'platform' => $platform,
    'guide' => $guide,
])
@endsection
