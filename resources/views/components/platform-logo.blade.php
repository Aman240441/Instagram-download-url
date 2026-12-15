@props(['slug', 'class' => 'w-8 h-8'])

@switch($slug)
    @case('instagram')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <defs>
                <linearGradient id="ig-grad-static" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#FEDA75"/>
                    <stop offset="25%" stop-color="#FA7E1E"/>
                    <stop offset="55%" stop-color="#D62976"/>
                    <stop offset="80%" stop-color="#962FBF"/>
                    <stop offset="100%" stop-color="#4F5BD5"/>
                </linearGradient>
            </defs>
            <rect width="24" height="24" rx="6" fill="url(#ig-grad-static)"/>
            <rect x="4.5" y="4.5" width="15" height="15" rx="4.2" fill="none" stroke="#fff" stroke-width="1.8"/>
            <circle cx="12" cy="12" r="3.4" fill="none" stroke="#fff" stroke-width="1.8"/>
            <circle cx="16.4" cy="7.6" r="1.1" fill="#fff"/>
        </svg>
        @break

    @case('youtube')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#FF0000"/>
            <path d="M18.8 9.2a2.1 2.1 0 0 0-1.5-1.5C16 7.3 12 7.3 12 7.3s-4 0-5.3.4a2.1 2.1 0 0 0-1.5 1.5C4.8 10.5 4.8 12 4.8 12s0 1.5.4 2.8a2.1 2.1 0 0 0 1.5 1.5c1.3.4 5.3.4 5.3.4s4 0 5.3-.4a2.1 2.1 0 0 0 1.5-1.5c.4-1.3.4-2.8.4-2.8s0-1.5-.4-2.8Z" fill="#fff" fill-opacity="0.18"/>
            <path d="M10.2 15.1V8.9L15.6 12l-5.4 3.1Z" fill="#fff"/>
        </svg>
        @break

    @case('pinterest')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#E60023"/>
            <path d="M12.1 5.2c-3.9 0-6.1 2.6-6.1 5.4 0 1.3.7 2.9 1.8 3.4.2.1.3 0 .4-.2l.3-1.1c0-.1 0-.2-.1-.3-.4-.5-.7-1.2-.7-2.1 0-2.1 1.6-4 4.2-4 2.3 0 3.9 1.4 3.9 3.6 0 2.4-1.2 4.1-2.8 4.1-.9 0-1.5-.7-1.3-1.6.3-1 .8-2.1.8-2.9 0-.7-.4-1.2-1.1-1.2-.9 0-1.6.9-1.6 2.1 0 .8.3 1.3.3 1.3l-1.1 4.6c-.3 1.3 0 2.9 0 3.1 0 .1.2.1.2 0 .1-.1 1.2-1.5 1.6-2.9l.6-2.3c.3.6 1.2 1.1 2.2 1.1 2.9 0 5-2.6 5-6 0-2.9-2.5-5.1-6.1-5.1Z" fill="#fff"/>
        </svg>
        @break

    @case('facebook')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#1877F2"/>
            <path d="M15.4 13.5l.5-3.1h-3v-2c0-.9.4-1.7 1.8-1.7h1.4V4.1s-1.2-.2-2.4-.2c-2.5 0-4.1 1.5-4.1 4.2v2.3H6.9v3.1h2.7v7.5h3.3v-7.5h2.5Z" fill="#fff"/>
        </svg>
        @break

    @case('twitter')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#0F1419"/>
            <path d="M16.9 5.5h2.3l-5 5.7 5.9 7.8h-4.6l-3.6-4.7-4.1 4.7H5.5l5.4-6.1L5.2 5.5h4.7l3.3 4.3 3.7-4.3Zm-.8 12.1h1.3L9.3 6.8H7.9l8.2 10.8Z" fill="#fff"/>
        </svg>
        @break

    @case('tiktok')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#010101"/>
            <path d="M16.8 8.7a3.9 3.9 0 0 1-2.4-2.5V5.5h-2.3v8.8a2 2 0 1 1-1.4-1.9v-2.4a4.4 4.4 0 1 0 3.7 4.3V9.6a6.2 6.2 0 0 0 3.6 1.1V8.5c-.4 0-.8.1-1.2.2Z" fill="#25F4EE" transform="translate(-0.5,-0.4)"/>
            <path d="M16.8 8.7a3.9 3.9 0 0 1-2.4-2.5V5.5h-2.3v8.8a2 2 0 1 1-1.4-1.9v-2.4a4.4 4.4 0 1 0 3.7 4.3V9.6a6.2 6.2 0 0 0 3.6 1.1V8.5c-.4 0-.8.1-1.2.2Z" fill="#FE2C55" transform="translate(0.5,0.4)"/>
            <path d="M16.8 8.7a3.9 3.9 0 0 1-2.4-2.5V5.5h-2.3v8.8a2 2 0 1 1-1.4-1.9v-2.4a4.4 4.4 0 1 0 3.7 4.3V9.6a6.2 6.2 0 0 0 3.6 1.1V8.5c-.4 0-.8.1-1.2.2Z" fill="#fff"/>
        </svg>
        @break

    @case('vimeo')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#1AB7EA"/>
            <path d="M18.9 8.6c-.1 1.7-1.3 4.1-3.6 7.1-2.4 3.1-4.4 4.7-6.1 4.7-1 0-1.9-1-2.6-2.9l-1.4-5.2c-.5-1.9-1.1-2.9-1.7-2.9-.1 0-.6.3-1.4.8l-.8-1.1c.9-.8 1.8-1.6 2.6-2.3 1.2-1 2.1-1.6 2.7-1.6 1.4-.1 2.3.8 2.6 2.8.4 2.2.6 3.5.8 4.1.4 2 .9 3 1.4 3 .4 0 1-.6 1.8-1.9.8-1.3 1.2-2.2 1.3-2.9.1-1.1-.3-1.6-1.3-1.6-.5 0-.9.1-1.4.3.9-3 2.7-4.5 5.3-4.4 1.9.1 2.8 1.3 2.7 3.8Z" fill="#fff"/>
        </svg>
        @break

    @case('dailymotion')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#0066DC"/>
            <path d="M14.6 5.2v5.3a3.6 3.6 0 0 0-2.8-1.2c-2.5 0-4.4 2-4.4 4.7s1.9 4.7 4.4 4.7c1.2 0 2.2-.5 2.8-1.3v1h2.6V5.2h-2.6Zm-2.3 11.1c-1.3 0-2.2-1-2.2-2.3s.9-2.3 2.2-2.3 2.3 1 2.3 2.3-.9 2.3-2.3 2.3Z" fill="#fff"/>
        </svg>
        @break

    @case('soundcloud')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#FF5500"/>
            <path d="M4.3 13.6v2.1c0 .3.2.5.5.5s.5-.2.5-.5v-2.1c0-.3-.2-.5-.5-.5s-.5.2-.5.5Zm1.7-1.4v3.5c0 .3.2.5.5.5s.5-.2.5-.5v-3.5c0-.3-.2-.5-.5-.5s-.5.2-.5.5Zm1.7-.7v4.2c0 .3.2.5.5.5s.5-.2.5-.5v-4.2c0-.3-.2-.5-.5-.5s-.5.2-.5.5Zm1.7-.8v5c0 .3.2.5.5.5s.5-.2.5-.5v-5c0-.3-.2-.5-.5-.5s-.5.2-.5.5Zm1.7-1.4v6.4c0 .3.2.5.5.5h5.8a2.4 2.4 0 0 0 .3-4.8 3.6 3.6 0 0 0-6.6-2.1Z" fill="#fff"/>
        </svg>
        @break

    @case('reddit')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#FF4500"/>
            <circle cx="12" cy="13.2" r="5.3" fill="#fff"/>
            <circle cx="10.1" cy="12.7" r="0.9" fill="#FF4500"/>
            <circle cx="13.9" cy="12.7" r="0.9" fill="#FF4500"/>
            <path d="M10 15.2c.6.5 1.3.7 2 .7s1.4-.2 2-.7" fill="none" stroke="#FF4500" stroke-width="1.1" stroke-linecap="round"/>
            <circle cx="6.7" cy="11.4" r="1.2" fill="#fff"/>
            <circle cx="17.3" cy="11.4" r="1.2" fill="#fff"/>
            <path d="M12 8l.9-2.8 2.3.5" fill="none" stroke="#fff" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="16" cy="5.9" r="1" fill="#fff"/>
        </svg>
        @break

    @case('threads')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#101010"/>
            <path d="M15.4 11.4c-.2-2.1-1.5-3.3-3.5-3.3-1.4 0-2.6.6-3.2 1.7l1.3.9c.4-.6 1.1-1 1.9-1 1.1 0 1.8.6 1.9 1.6-.6-.2-1.3-.3-2-.2-1.9.1-3.1 1.2-3 2.8.1 1.5 1.3 2.5 3 2.5 1.4 0 2.5-.6 3-1.7.4-.8.5-1.9.6-3.3Zm-2.1 2.7c-.4.6-1 .9-1.7.9-.8 0-1.3-.4-1.3-1 0-.7.6-1.2 1.6-1.2.6 0 1.1.1 1.6.3 0 .4-.1.7-.2 1Z" fill="#fff"/>
            <path d="M12 4.5a7.5 7.5 0 1 0 5.3 12.8l-1.1-1.1A6 6 0 1 1 18 12c0 1.2-.3 2.1-.8 2.5-.3.2-.7.2-.9-.1" fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        @break

    @case('snapchat')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#FFFC00"/>
            <path d="M12 5.3c-2.1 0-3.6 1.5-3.6 3.7v1.1c-.4.1-.8 0-1.1-.1-.3-.1-.6.1-.6.4 0 .4.5.7.9.9.2.1.4.2.5.4-.3.9-1.2 1.8-2.3 2.2-.3.1-.4.4-.2.6.4.4 1.1.7 1.8.8.1.3.2.7.5.8.3.1.7 0 1.2.1.6.1 1.3.8 2.9.8s2.3-.7 2.9-.8c.5-.1.9 0 1.2-.1.3-.1.4-.5.5-.8.7-.1 1.4-.4 1.8-.8.2-.2.1-.5-.2-.6-1.1-.4-2-1.3-2.3-2.2.1-.2.3-.3.5-.4.4-.2.9-.5.9-.9 0-.3-.3-.5-.6-.4-.3.1-.7.2-1.1.1V9c0-2.2-1.5-3.7-3.6-3.7Z" fill="#fff" stroke="#111" stroke-width="1.1" stroke-linejoin="round"/>
        </svg>
        @break

    @case('direct_audio')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#059669"/>
            <path d="M9 16.5a2 2 0 1 1-2-2 2 2 0 0 1 2 2Zm7-1.5a2 2 0 1 1-2-2 2 2 0 0 1 2 2ZM9 14.5V7.5l7-1.5v7" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break

    @case('direct_image')
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#4F46E5"/>
            <rect x="5" y="6" width="14" height="12" rx="2" fill="none" stroke="#fff" stroke-width="1.7"/>
            <circle cx="9.2" cy="9.8" r="1.3" fill="#fff"/>
            <path d="M5.5 16l4-3.8 2.8 2.6 2.5-2.3L18.5 16" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break

    @default
        <svg viewBox="0 0 24 24" class="{{ $class }}" aria-hidden="true">
            <rect width="24" height="24" rx="6" fill="#7C3AED"/>
            <path d="M10 8.5v7l6-3.5-6-3.5Z" fill="#fff"/>
        </svg>
@endswitch
