@props(['type' => 'intro', 'platform' => 'instagram', 'label' => 'Media'])

@php
    $accent = '#7C22F5';
    $accentDark = '#6418D9';
@endphp

@if($type === 'intro')
    <svg viewBox="0 0 360 220" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $label }} Downloader Preview">
        <rect width="360" height="220" rx="16" fill="#F3E8FF"/>
        <rect x="28" y="28" width="304" height="164" rx="14" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="46" y="48" width="120" height="124" rx="10" fill="#F7F8FC" stroke="#E2E8F0"/>
        <circle cx="106" cy="98" r="24" fill="#7C22F5" fill-opacity="0.12"/>
        <polygon points="100,87 120,98 100,109" fill="#7C22F5"/>
        <rect x="64" y="138" width="84" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="184" y="54" width="126" height="14" rx="7" fill="#101828" fill-opacity="0.85"/>
        <rect x="184" y="78" width="96" height="10" rx="5" fill="#64748B" fill-opacity="0.45"/>
        <rect x="184" y="106" width="60" height="22" rx="6" fill="#F3E8FF"/>
        <text x="214" y="121" text-anchor="middle" fill="#7C22F5" font-size="10" font-weight="700" font-family="Inter, sans-serif">MP4 / HD</text>
        <rect x="252" y="106" width="58" height="22" rx="6" fill="#ECFDF5"/>
        <text x="281" y="121" text-anchor="middle" fill="#16A34A" font-size="10" font-weight="700" font-family="Inter, sans-serif">MP3</text>
        <rect x="184" y="142" width="126" height="30" rx="8" fill="#7C22F5"/>
        <text x="247" y="161" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="700" font-family="Inter, sans-serif">Get Media</text>
    </svg>

@elseif($type === 'step_copy')
    <svg viewBox="0 0 320 170" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Copy the URL step">
        <rect width="320" height="170" rx="14" fill="#F3E8FF"/>
        <rect x="24" y="42" width="272" height="86" rx="12" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="38" y="58" width="244" height="28" rx="8" fill="#F7F8FC" stroke="#CBD5E1"/>
        <text x="50" y="76" fill="#64748B" font-size="10" font-family="monospace">https://{{ strtolower($platform) }}.com/post/...</text>
        <rect x="196" y="96" width="86" height="22" rx="6" fill="#7C22F5"/>
        <text x="239" y="110" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="700" font-family="Inter, sans-serif">Copy Link</text>
        <path d="M262 114L270 128L274 121L282 120L262 114Z" fill="#101828" stroke="#FFFFFF" stroke-width="1.5"/>
    </svg>

@elseif($type === 'step_paste')
    <svg viewBox="0 0 320 170" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Paste the link step">
        <rect width="320" height="170" rx="14" fill="#EDE9FE"/>
        <rect x="20" y="52" width="280" height="66" rx="14" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="32" y="68" width="140" height="34" rx="8" fill="#F7F8FC"/>
        <text x="42" y="89" fill="#64748B" font-size="10" font-family="Inter, sans-serif">Paste link here...</text>
        <rect x="178" y="68" width="54" height="34" rx="8" fill="#F3E8FF" stroke="#7C22F5"/>
        <text x="205" y="89" text-anchor="middle" fill="#7C22F5" font-size="10" font-weight="700" font-family="Inter, sans-serif">Paste</text>
        <rect x="238" y="68" width="52" height="34" rx="8" fill="#7C22F5"/>
        <text x="264" y="89" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="700" font-family="Inter, sans-serif">Go</text>
    </svg>

@elseif($type === 'step_download')
    <svg viewBox="0 0 320 170" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Download media step">
        <rect width="320" height="170" rx="14" fill="#E0E7FF"/>
        <rect x="28" y="26" width="264" height="118" rx="12" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="44" y="42" width="76" height="58" rx="8" fill="#F7F8FC" stroke="#E2E8F0"/>
        <circle cx="82" cy="71" r="14" fill="#7C22F5" fill-opacity="0.14"/>
        <polygon points="78,64 90,71 78,78" fill="#7C22F5"/>
        <rect x="132" y="44" width="140" height="12" rx="6" fill="#101828" fill-opacity="0.8"/>
        <rect x="132" y="64" width="90" height="10" rx="5" fill="#64748B" fill-opacity="0.4"/>
        <rect x="44" y="110" width="232" height="24" rx="7" fill="#16A34A"/>
        <text x="160" y="126" text-anchor="middle" fill="#FFFFFF" font-size="10.5" font-weight="700" font-family="Inter, sans-serif">Download Selected Format</text>
    </svg>

@elseif($type === 'alt_method')
    <svg viewBox="0 0 380 230" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Alternative media workflow">
        <rect width="380" height="230" rx="16" fill="#F7F8FC" stroke="#E2E8F0"/>
        <rect x="24" y="24" width="332" height="48" rx="10" fill="#FFFFFF" stroke="#E2E8F0"/>
        <circle cx="46" cy="48" r="10" fill="#7C22F5" fill-opacity="0.15"/>
        <path d="M42 48H50M46 44V52" stroke="#7C22F5" stroke-width="1.8" stroke-linecap="round"/>
        <rect x="66" y="42" width="190" height="12" rx="6" fill="#E2E8F0"/>
        <rect x="272" y="35" width="70" height="26" rx="7" fill="#7C22F5"/>
        <text x="307" y="52" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="700" font-family="Inter, sans-serif">Analyze</text>

        <rect x="24" y="88" width="158" height="118" rx="12" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="38" y="104" width="60" height="18" rx="5" fill="#F3E8FF"/>
        <text x="68" y="116" text-anchor="middle" fill="#7C22F5" font-size="9" font-weight="700" font-family="Inter, sans-serif">Video / MP4</text>
        <rect x="38" y="132" width="130" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="38" y="148" width="100" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="38" y="170" width="130" height="22" rx="6" fill="#101828"/>
        <text x="103" y="185" text-anchor="middle" fill="#FFFFFF" font-size="9.5" font-weight="700" font-family="Inter, sans-serif">Direct Stream</text>

        <rect x="198" y="88" width="158" height="118" rx="12" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="212" y="104" width="72" height="18" rx="5" fill="#ECFDF5"/>
        <text x="248" y="116" text-anchor="middle" fill="#16A34A" font-size="9" font-weight="700" font-family="Inter, sans-serif">FFmpeg Tools</text>
        <rect x="212" y="132" width="130" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="212" y="148" width="110" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="212" y="170" width="130" height="22" rx="6" fill="#7C22F5"/>
        <text x="277" y="185" text-anchor="middle" fill="#FFFFFF" font-size="9.5" font-weight="700" font-family="Inter, sans-serif">Convert Format</text>
    </svg>

@elseif($type === 'feat_photo')
    <svg viewBox="0 0 320 200" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Photo downloader preview">
        <rect width="320" height="200" rx="14" fill="#F3E8FF"/>
        <rect x="36" y="34" width="140" height="126" rx="12" transform="rotate(-5 36 34)" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="128" y="28" width="148" height="136" rx="12" fill="#FFFFFF" stroke="#CBD5E1"/>
        <rect x="140" y="40" width="124" height="90" rx="8" fill="#EDE9FE"/>
        <circle cx="174" cy="70" r="12" fill="#7C22F5" fill-opacity="0.25"/>
        <path d="M144 122L178 88L206 112L228 94L260 122H144Z" fill="#7C22F5" fill-opacity="0.45"/>
        <rect x="140" y="138" width="76" height="10" rx="5" fill="#E2E8F0"/>
        <rect x="224" y="136" width="40" height="14" rx="5" fill="#7C22F5"/>
        <text x="244" y="146" text-anchor="middle" fill="#FFFFFF" font-size="8" font-weight="700" font-family="Inter, sans-serif">JPG</text>
    </svg>

@elseif($type === 'feat_reels')
    <svg viewBox="0 0 320 200" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Reels and short video preview">
        <rect width="320" height="200" rx="14" fill="#EDE9FE"/>
        <rect x="112" y="18" width="96" height="164" rx="16" fill="#101828"/>
        <rect x="120" y="28" width="80" height="144" rx="10" fill="#7C22F5" fill-opacity="0.25"/>
        <circle cx="160" cy="96" r="20" fill="#7C22F5"/>
        <polygon points="155,87 171,96 155,105" fill="#FFFFFF"/>
        <rect x="130" y="144" width="60" height="16" rx="8" fill="#FFFFFF"/>
        <text x="160" y="155" text-anchor="middle" fill="#7C22F5" font-size="8.5" font-weight="700" font-family="Inter, sans-serif">Reels MP4</text>
    </svg>

@elseif($type === 'feat_carousel')
    <svg viewBox="0 0 320 200" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Carousel and gallery preview">
        <rect width="320" height="200" rx="14" fill="#F3E8FF"/>
        <rect x="26" y="48" width="80" height="104" rx="10" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="214" y="48" width="80" height="104" rx="10" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="96" y="24" width="128" height="152" rx="14" fill="#FFFFFF" stroke="#7C22F5" stroke-width="2"/>
        <rect x="108" y="38" width="104" height="96" rx="8" fill="#EDE9FE"/>
        <circle cx="144" cy="154" r="4" fill="#7C22F5"/>
        <circle cx="160" cy="154" r="4" fill="#CBD5E1"/>
        <circle cx="176" cy="154" r="4" fill="#CBD5E1"/>
    </svg>

@elseif($type === 'feat_audio')
    <svg viewBox="0 0 320 200" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Audio stream preview">
        <rect width="320" height="200" rx="14" fill="#ECFDF5"/>
        <rect x="34" y="38" width="252" height="124" rx="14" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="56" y="88" width="10" height="26" rx="5" fill="#7C22F5"/>
        <rect x="74" y="72" width="10" height="58" rx="5" fill="#7C22F5"/>
        <rect x="92" y="82" width="10" height="38" rx="5" fill="#7C22F5"/>
        <rect x="110" y="64" width="10" height="74" rx="5" fill="#7C22F5"/>
        <rect x="128" y="78" width="10" height="46" rx="5" fill="#7C22F5"/>
        <rect x="146" y="86" width="10" height="30" rx="5" fill="#7C22F5"/>
        <rect x="178" y="72" width="84" height="22" rx="6" fill="#F3E8FF"/>
        <text x="220" y="86" text-anchor="middle" fill="#7C22F5" font-size="10" font-weight="700" font-family="Inter, sans-serif">MP3 / M4A</text>
        <rect x="178" y="106" width="84" height="24" rx="7" fill="#16A34A"/>
        <text x="220" y="122" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="700" font-family="Inter, sans-serif">Extract</text>
    </svg>

@else
    {{-- Default feat_video --}}
    <svg viewBox="0 0 320 200" class="w-full h-auto rounded-xl" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Video downloader preview">
        <rect width="320" height="200" rx="14" fill="#F3E8FF"/>
        <rect x="36" y="30" width="248" height="140" rx="14" fill="#FFFFFF" stroke="#E2E8F0"/>
        <rect x="50" y="44" width="220" height="90" rx="10" fill="#101828"/>
        <circle cx="160" cy="89" r="20" fill="#7C22F5"/>
        <polygon points="154,80 172,89 154,98" fill="#FFFFFF"/>
        <rect x="50" y="144" width="120" height="12" rx="6" fill="#E2E8F0"/>
        <rect x="206" y="142" width="64" height="16" rx="6" fill="#7C22F5"/>
        <text x="238" y="153" text-anchor="middle" fill="#FFFFFF" font-size="8.5" font-weight="700" font-family="Inter, sans-serif">MP4 HD</text>
    </svg>
@endif
