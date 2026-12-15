@extends('layouts.app')

@push('head')
<meta property="og:image" content="{{ $article['image_url'] }}">
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BlogPosting",
    "headline": @json($article['title']),
    "description": @json($article['meta_description']),
    "image": @json($article['image_url']),
    "datePublished": "{{ $article['published_at'] }}",
    "dateModified": "{{ $article['updated_at'] }}",
    "author": {
        "@@type": "Organization",
        "name": @json($article['author']['name']),
        "url": @json($article['author']['url'])
    },
    "publisher": {
        "@@type": "Organization",
        "name": "Akaria Innovations",
        "url": "https://akariainnovations.com"
    },
    "mainEntityOfPage": @json(url('/blog/' . $article['slug']))
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
        { "@@type": "ListItem", "position": 1, "name": "Home", "item": "{{ route('home') }}" },
        { "@@type": "ListItem", "position": 2, "name": "Blog", "item": "{{ route('blog.index') }}" },
        { "@@type": "ListItem", "position": 3, "name": @json($article['category_name']), "item": "{{ route('blog.index', ['category' => $article['category']]) }}" },
        { "@@type": "ListItem", "position": 4, "name": @json($article['tool_name']), "item": "{{ url('/blog/' . $article['slug']) }}" }
    ]
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        @foreach($article['faqs'] as $idx => $faq)
        {
            "@@type": "Question",
            "name": @json($faq['q']),
            "acceptedAnswer": { "@@type": "Answer", "text": @json($faq['a']) }
        }{{ $loop->last ? '' : ',' }}
        @endforeach
    ]
}
</script>
@endpush

@section('content')
<div class="bg-[#F7F8FC] dark:bg-slate-950 py-8">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6">
        {{-- Breadcrumbs --}}
        <nav class="text-xs text-[#64748B] dark:text-slate-400 mb-5 flex flex-wrap items-center gap-1.5">
            <a href="{{ route('home') }}" class="hover:text-[#7C22F5]">Home</a>
            <span>/</span>
            <a href="{{ route('blog.index') }}" class="hover:text-[#7C22F5]">Blog</a>
            <span>/</span>
            <a href="{{ route('blog.index', ['category' => $article['category']]) }}" class="hover:text-[#7C22F5]">{{ $article['category_name'] }}</a>
            <span>/</span>
            <span class="text-[#101828] dark:text-white font-semibold">{{ $article['tool_name'] }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row items-start gap-7">
            {{-- Main Article Content --}}
            <article class="w-full lg:w-[68%] bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-6 sm:p-10 shadow-xs space-y-8">
                <header class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-3 py-1 rounded-full bg-[#7C22F5]/10 text-[#7C22F5] font-bold">{{ $article['category_name'] }}</span>
                        <span class="text-[#64748B]">Published {{ $article['published_at'] }} • Updated {{ $article['updated_at'] }}</span>
                        <span class="text-[#64748B]">• {{ $article['reading_time'] }} min read</span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-extrabold text-[#101828] dark:text-white leading-tight">
                        {{ $article['title'] }}
                    </h1>

                    <div class="flex items-center gap-3 pt-1 text-xs text-[#64748B]">
                        <span class="font-semibold text-[#101828] dark:text-slate-200">{{ $article['author']['name'] }}</span>
                        <span>•</span>
                        <span>{{ $article['author']['role'] }}</span>
                    </div>

                    <figure class="pt-2">
                        <img src="{{ $article['image_url'] }}" alt="{{ $article['image_alt'] }}" width="1200" height="630" class="w-full rounded-2xl border border-[#E2E8F0] dark:border-slate-800" loading="eager">
                    </figure>
                </header>

                <div class="space-y-7 text-sm sm:text-base leading-relaxed text-[#334155] dark:text-slate-300">
                    <section id="sec-intro">
                        <p>{{ $article['intro'] }} You can launch <a href="{{ url($article['tool_url']) }}" class="text-[#7C22F5] font-semibold hover:underline">{{ $article['tool_name'] }}</a> directly in your browser without creating an account.</p>
                    </section>

                    <section id="sec-what-is" class="space-y-2">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">What Is {{ $article['tool_name'] }}?</h2>
                        <p>{{ $article['definition'] }}</p>
                    </section>

                    <section id="sec-how-works" class="space-y-2">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">How Does {{ $article['tool_name'] }} Work?</h2>
                        <p>{{ $article['how_it_works'] }}</p>
                    </section>

                    <section id="sec-why-use" class="space-y-2.5">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Why Use Our {{ $article['tool_name'] }}?</h2>
                        <ul class="list-disc list-inside space-y-1.5">
                            @foreach($article['why_use'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </section>

                    <section id="sec-features" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Key Features</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach($article['features'] as $feat)
                                <div class="p-4 rounded-xl bg-[#F7F8FC] dark:bg-slate-800/60 border border-[#E2E8F0] dark:border-slate-700">
                                    <h3 class="font-bold text-sm text-[#101828] dark:text-white">{{ $feat['title'] }}</h3>
                                    <p class="mt-1.5 mg-card-desc">{{ $feat['desc'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section id="sec-steps" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">How to Use {{ $article['tool_name'] }} — Step-by-Step Guide</h2>
                        <ol class="list-decimal list-inside space-y-2">
                            @foreach($article['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                        <div class="pt-2">
                            <a href="{{ url($article['tool_url']) }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-bold shadow-sm transition">
                                {{ $article['cta_label'] }} →
                            </a>
                        </div>
                    </section>

                    <section id="sec-formats" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Supported Formats and Settings</h2>
                        <div class="overflow-x-auto rounded-xl border border-[#E2E8F0] dark:border-slate-700">
                            <table class="w-full text-left text-xs sm:text-sm">
                                <tbody class="divide-y divide-[#E2E8F0] dark:divide-slate-700">
                                    <tr><th class="p-3 bg-[#F7F8FC] dark:bg-slate-800 font-bold w-44">Supported Inputs</th><td class="p-3">{{ $article['formats_in'] }}</td></tr>
                                    <tr><th class="p-3 bg-[#F7F8FC] dark:bg-slate-800 font-bold">Supported Outputs</th><td class="p-3">{{ $article['formats_out'] }}</td></tr>
                                    <tr><th class="p-3 bg-[#F7F8FC] dark:bg-slate-800 font-bold">Configuration</th><td class="p-3">{{ $article['settings_summary'] }}</td></tr>
                                    <tr><th class="p-3 bg-[#F7F8FC] dark:bg-slate-800 font-bold">Known Limitations</th><td class="p-3">{{ $article['limitations'] }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="sec-use-cases" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Practical Use Cases</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach($article['use_cases'] as $uc)
                                <div class="p-4 rounded-xl border border-[#E2E8F0] dark:border-slate-700">
                                    <h3 class="font-bold text-sm text-[#101828] dark:text-white">{{ $uc['group'] }}</h3>
                                    <p class="mt-1.5 mg-card-desc">{{ $uc['desc'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section id="sec-benefits" class="space-y-2">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Benefits of Using This Tool</h2>
                        <ul class="list-disc list-inside space-y-1.5">
                            @foreach($article['benefits'] as $b)
                                <li>{{ $b }}</li>
                            @endforeach
                        </ul>
                    </section>

                    <section id="sec-troubleshooting" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Common Problems and Solutions</h2>
                        <div class="space-y-2.5">
                            @foreach($article['troubleshooting'] as $tr)
                                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-[#E2E8F0] dark:border-slate-700">
                                    <h3 class="font-bold text-sm text-[#101828] dark:text-white">{{ $tr['issue'] }}</h3>
                                    <p class="mt-1.5 mg-card-desc">{{ $tr['fix'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section id="sec-tips" class="space-y-2">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Tips for Better Results</h2>
                        <ul class="list-disc list-inside space-y-1.5">
                            @foreach($article['tips'] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </section>

                    <section id="sec-privacy" class="space-y-2">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Privacy and Security</h2>
                        <p>{{ $article['privacy_note'] }}</p>
                    </section>

                    <section id="sec-faqs" class="space-y-3">
                        <h2 class="text-xl font-extrabold text-[#101828] dark:text-white">Frequently Asked Questions</h2>
                        <div class="space-y-2.5">
                            @foreach($article['faqs'] as $faq)
                                <div class="p-4 rounded-xl border border-[#E2E8F0] dark:border-slate-700">
                                    <h3 class="font-bold text-sm text-[#101828] dark:text-white">{{ $faq['q'] }}</h3>
                                    <p class="mt-1.5 mg-faq-answer">{{ $faq['a'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section id="sec-conclusion" class="p-6 rounded-2xl bg-gradient-to-r from-[#7C22F5] to-[#9333EA] text-white space-y-3">
                        <h2 class="text-xl font-extrabold">Ready to Get Started?</h2>
                        <p class="text-sm text-white/90">{{ $article['conclusion'] }}</p>
                        <a href="{{ url($article['tool_url']) }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white text-[#7C22F5] font-bold text-sm shadow-sm hover:bg-slate-50 transition">
                            {{ $article['cta_label'] }} →
                        </a>
                    </section>
                </div>
            </article>

            {{-- Right Sidebar (TOC + Tool CTA + Related Articles) --}}
            <aside class="w-full lg:w-[32%] space-y-5 lg:sticky lg:top-20">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 shadow-xs space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#7C22F5]">Launch Tool</div>
                    <h2 class="text-lg font-extrabold text-[#101828] dark:text-white">{{ $article['tool_name'] }}</h2>
                    <p class="text-xs text-[#64748B] dark:text-slate-400">{{ $article['badge_text'] }} • Free • No Sign-up</p>
                    <a href="{{ url($article['tool_url']) }}" class="w-full py-3 px-4 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-bold text-center block transition">
                        {{ $article['cta_label'] }} →
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 shadow-xs">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B] mb-3">Table of Contents</h3>
                    <ul class="space-y-1.5 text-xs font-medium text-[#334155] dark:text-slate-300">
                        <li><a href="#sec-what-is" class="hover:text-[#7C22F5]">What Is This Tool?</a></li>
                        <li><a href="#sec-how-works" class="hover:text-[#7C22F5]">How Does It Work?</a></li>
                        <li><a href="#sec-features" class="hover:text-[#7C22F5]">Key Features</a></li>
                        <li><a href="#sec-steps" class="hover:text-[#7C22F5]">Step-by-Step Guide</a></li>
                        <li><a href="#sec-formats" class="hover:text-[#7C22F5]">Supported Formats &amp; Settings</a></li>
                        <li><a href="#sec-use-cases" class="hover:text-[#7C22F5]">Practical Use Cases</a></li>
                        <li><a href="#sec-troubleshooting" class="hover:text-[#7C22F5]">Common Problems &amp; Solutions</a></li>
                        <li><a href="#sec-privacy" class="hover:text-[#7C22F5]">Privacy &amp; Security</a></li>
                        <li><a href="#sec-faqs" class="hover:text-[#7C22F5]">Frequently Asked Questions</a></li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-5 shadow-xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Related Articles</h3>
                    <div class="space-y-2.5">
                        @foreach($relatedArticles as $rel)
                            <a href="{{ route('blog.show', ['slug' => $rel['slug']]) }}" class="block p-2.5 rounded-xl border border-[#E2E8F0] dark:border-slate-800 hover:border-[#7C22F5] transition">
                                <div class="text-[10px] font-bold text-[#7C22F5]">{{ $rel['category_name'] }}</div>
                                <div class="text-xs font-bold text-[#101828] dark:text-white mt-0.5 line-clamp-2">{{ $rel['title'] }}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
