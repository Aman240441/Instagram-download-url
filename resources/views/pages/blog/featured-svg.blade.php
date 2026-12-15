{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">
    <defs>
        <linearGradient id="bg-g" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#4318D1"/>
            <stop offset="55%" stop-color="#7C22F5"/>
            <stop offset="100%" stop-color="#A21CAF"/>
        </linearGradient>
    </defs>
    <rect width="1200" height="630" fill="url(#bg-g)"/>
    <circle cx="1060" cy="110" r="180" fill="#ffffff" fill-opacity="0.06"/>
    <circle cx="140" cy="540" r="140" fill="#ffffff" fill-opacity="0.05"/>

    <rect x="64" y="64" width="1072" height="502" rx="28" fill="#ffffff" fill-opacity="0.96"/>
    <rect x="104" y="108" width="230" height="36" rx="18" fill="#F3E8FF"/>
    <text x="219" y="131" text-anchor="middle" font-family="Inter, Segoe UI, sans-serif" font-size="16" font-weight="700" fill="#7C22F5">{{ strtoupper($article['category_name']) }}</text>

    <text x="104" y="218" font-family="Inter, Segoe UI, sans-serif" font-size="44" font-weight="800" fill="#101828">{{ \Illuminate\Support\Str::limit($article['tool_name'], 38) }}</text>
    <text x="104" y="266" font-family="Inter, Segoe UI, sans-serif" font-size="22" font-weight="500" fill="#64748B">{{ \Illuminate\Support\Str::limit($article['meta_description'], 76) }}</text>

    <rect x="104" y="320" width="460" height="96" rx="16" fill="#F7F8FC" stroke="#E2E8F0" stroke-width="2"/>
    <text x="128" y="354" font-family="Inter, Segoe UI, sans-serif" font-size="14" font-weight="700" fill="#64748B">SUPPORTED INPUTS</text>
    <text x="128" y="388" font-family="Inter, Segoe UI, sans-serif" font-size="18" font-weight="700" fill="#101828">{{ \Illuminate\Support\Str::limit($article['formats_in'], 36) }}</text>

    <rect x="604" y="320" width="492" height="96" rx="16" fill="#F7F8FC" stroke="#E2E8F0" stroke-width="2"/>
    <text x="628" y="354" font-family="Inter, Segoe UI, sans-serif" font-size="14" font-weight="700" fill="#64748B">SUPPORTED OUTPUTS</text>
    <text x="628" y="388" font-family="Inter, Segoe UI, sans-serif" font-size="18" font-weight="700" fill="#7C22F5">{{ \Illuminate\Support\Str::limit($article['formats_out'], 38) }}</text>

    <rect x="104" y="456" width="240" height="52" rx="14" fill="#7C22F5"/>
    <text x="224" y="488" text-anchor="middle" font-family="Inter, Segoe UI, sans-serif" font-size="17" font-weight="700" fill="#ffffff">{{ $article['badge_text'] }}</text>

    <text x="1096" y="488" text-anchor="end" font-family="Inter, Segoe UI, sans-serif" font-size="18" font-weight="700" fill="#64748B">Akaria Innovations • {{ $article['reading_time'] }} min read</text>
</svg>
