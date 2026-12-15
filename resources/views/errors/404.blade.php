@php
    $seoTitle = '404 — Page Not Found | Akaria Innovations';
    $seoDescription = 'The requested page could not be found.';
    $robotsMeta = 'noindex, nofollow';
@endphp
@extends('layouts.app')

@section('content')
<section class="max-w-3xl mx-auto px-4 py-16 text-center">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 sm:p-12 shadow-sm">
        <div class="text-5xl font-extrabold text-[#7C22F5]">404</div>
        <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">Page Not Found</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
            The URL you requested does not exist or may have moved. Explore our tools below:
        </p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3 text-sm font-semibold">
            <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white">Media Downloader</a>
            <a href="{{ url('/image-converter.html') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-[#7C22F5]">Image Studio</a>
            <a href="{{ route('pdf.studio') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-[#7C22F5]">PDF Studio</a>
            <a href="{{ route('blog.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-[#7C22F5]">Blog &amp; Guides</a>
        </div>
    </div>
</section>
@endsection
