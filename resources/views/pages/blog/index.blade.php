@extends('layouts.app')

@section('content')
<div class="bg-[#F7F8FC] dark:bg-slate-950 min-h-[calc(100vh-4rem)]">
    <section class="bg-gradient-to-b from-[#F3EEFF] to-[#F7F8FC] dark:from-violet-950/30 dark:to-slate-950 pt-10 pb-8 px-4">
        <div class="max-w-[1440px] mx-auto text-center">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#101828] dark:text-white tracking-tight">
                Guides, Tutorials &amp; Tool Documentation
            </h1>
            <p class="mt-2.5 text-sm sm:text-base text-[#64748B] dark:text-slate-400 max-w-2xl mx-auto">
                Practical step-by-step guides, format comparisons, and privacy workflows for all {{ $totalCount }} functional tools.
            </p>

            {{-- Search --}}
            <form method="GET" action="{{ route('blog.index') }}" class="mt-6 max-w-xl mx-auto flex gap-2">
                @if($activeCategory !== 'all')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Search guides (e.g. Merge PDF, WEBP, YouTube, Compress)..." class="flex-1 rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm focus:outline-none focus:border-[#7C22F5]">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7C22F5] hover:bg-[#6418D9] text-white text-sm font-semibold">Search</button>
            </form>

            {{-- Category Filters --}}
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                <a href="{{ route('blog.index', $searchQuery ? ['q' => $searchQuery] : []) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $activeCategory === 'all' ? 'bg-[#7C22F5] text-white' : 'bg-white dark:bg-slate-900 border border-[#E2E8F0] dark:border-slate-800 text-[#64748B]' }}">
                    All Guides ({{ $totalCount }})
                </a>
                @foreach($categories as $catSlug => $catName)
                    <a href="{{ route('blog.index', array_filter(['category' => $catSlug, 'q' => $searchQuery])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $activeCategory === $catSlug ? 'bg-[#7C22F5] text-white' : 'bg-white dark:bg-slate-900 border border-[#E2E8F0] dark:border-slate-800 text-[#64748B]' }}">
                        {{ $catName }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 pb-16 space-y-10">
        @if($activeCategory === 'all' && $searchQuery === '' && $articles->currentPage() === 1 && count($featured) > 0)
            <div>
                <h2 class="text-lg font-extrabold text-[#101828] dark:text-white mb-4">Featured Guides</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($featured as $fa)
                        <article class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 overflow-hidden hover:shadow-md transition flex flex-col">
                            <a href="{{ route('blog.show', ['slug' => $fa['slug']]) }}" class="block aspect-[1200/630] bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <img src="{{ $fa['image_url'] }}" alt="{{ $fa['image_alt'] }}" width="1200" height="630" class="w-full h-full object-cover" loading="eager">
                            </a>
                            <div class="p-4 flex-1 flex flex-col justify-between">
                                <div>
                                    <span class="text-[11px] font-bold text-[#7C22F5]">{{ $fa['category_name'] }}</span>
                                    <h3 class="mt-1 font-bold text-sm text-[#101828] dark:text-white leading-snug">
                                        <a href="{{ route('blog.show', ['slug' => $fa['slug']]) }}" class="hover:text-[#7C22F5]">{{ $fa['title'] }}</a>
                                    </h3>
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-[#E2E8F0] dark:border-slate-800 flex items-center justify-between text-[11px] text-[#64748B]">
                                    <span>{{ $fa['reading_time'] }} min read</span>
                                    <a href="{{ url($fa['tool_url']) }}" class="font-semibold text-[#7C22F5] hover:underline">Open Tool →</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif

        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-extrabold text-[#101828] dark:text-white">
                    {{ $activeCategory === 'all' ? 'All Tool Guides' : ($categories[$activeCategory] ?? 'Guides') }}
                </h2>
                <span class="text-xs text-[#64748B]">{{ $articles->total() }} articles</span>
            </div>

            @if($articles->isEmpty())
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 p-10 text-center text-sm text-[#64748B]">
                    No articles matched your search. <a href="{{ route('blog.index') }}" class="text-[#7C22F5] font-semibold hover:underline">View all guides</a>.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($articles as $art)
                        <article class="bg-white dark:bg-slate-900 rounded-2xl border border-[#E2E8F0] dark:border-slate-800 overflow-hidden hover:border-[#7C22F5]/50 hover:shadow-sm transition flex flex-col">
                            <a href="{{ route('blog.show', ['slug' => $art['slug']]) }}" class="block aspect-[1200/630] bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <img src="{{ $art['image_url'] }}" alt="{{ $art['image_alt'] }}" width="1200" height="630" class="w-full h-full object-cover" loading="lazy">
                            </a>
                            <div class="p-5 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-[11px] text-[#64748B]">
                                        <span class="font-bold text-[#7C22F5]">{{ $art['category_name'] }}</span>
                                        <span>{{ $art['published_at'] }} • {{ $art['reading_time'] }} min read</span>
                                    </div>
                                    <h3 class="mt-2 font-bold text-base text-[#101828] dark:text-white leading-snug">
                                        <a href="{{ route('blog.show', ['slug' => $art['slug']]) }}" class="hover:text-[#7C22F5]">{{ $art['title'] }}</a>
                                    </h3>
                                    <p class="mt-1.5 text-xs text-[#64748B] dark:text-slate-400 line-clamp-2">{{ $art['meta_description'] }}</p>
                                </div>
                                <div class="mt-4 pt-3 border-t border-[#E2E8F0] dark:border-slate-800 flex items-center justify-between text-xs">
                                    <a href="{{ route('blog.show', ['slug' => $art['slug']]) }}" class="font-semibold text-[#101828] dark:text-white hover:text-[#7C22F5]">Read Guide →</a>
                                    <a href="{{ url($art['tool_url']) }}" class="px-2.5 py-1 rounded-lg bg-[#7C22F5]/10 text-[#7C22F5] font-semibold hover:bg-[#7C22F5] hover:text-white transition">{{ $art['tool_name'] }}</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $articles->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
