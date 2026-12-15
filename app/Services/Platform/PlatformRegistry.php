<?php

namespace App\Services\Platform;

use App\Services\Media\FfmpegService;
use App\Services\Media\FormatSelectionService;
use App\Services\Security\SafeHttpClient;
use App\Services\Security\UrlSecurityService;

class PlatformRegistry
{
    /** @var array<int, PlatformAdapterInterface> */
    private array $adapters;

    public function __construct(
        UrlSecurityService $urlSecurity,
        SafeHttpClient $httpClient,
        FfmpegService $ffmpeg,
        FormatSelectionService $formatSelection,
    ) {
        $this->adapters = [
            new RedditAdapter($urlSecurity, $httpClient, $ffmpeg, $formatSelection),
            new VimeoAdapter($urlSecurity, $httpClient, $ffmpeg, $formatSelection),
            new DailymotionAdapter($urlSecurity, $httpClient, $ffmpeg, $formatSelection),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'youtube', 'YouTube', 'limited',
                '/^(?:www\.|m\.|music\.)?(?:youtube\.com|youtu\.be)$/i',
                'https://www.youtube.com/oembed',
                'Official YouTube metadata and embedded playback are available. Direct file downloading is restricted by platform policy.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'soundcloud', 'SoundCloud', 'limited',
                '/^(?:www\.|m\.|on\.)?(?:soundcloud\.com|snd\.sc)$/i',
                'https://soundcloud.com/oembed',
                'Official SoundCloud metadata and embedded player are available. Direct audio downloading requires authorized API access.',
                'audio'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'pinterest', 'Pinterest', 'limited',
                '/^(?:www\.|in\.|uk\.)?(?:pinterest\.[a-z.]+|pin\.it)$/i',
                null,
                'Public Pinterest pin images are supported when publicly exposed; private boards or video pins require authorized access.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'twitter', 'X / Twitter', 'limited',
                '/^(?:www\.|mobile\.)?(?:twitter\.com|x\.com|t\.co)$/i',
                'https://publish.twitter.com/oembed',
                'Public X/Twitter metadata is available. Direct media downloading requires authorized API access.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'tiktok', 'TikTok', 'limited',
                '/^(?:www\.|vm\.|vt\.|m\.)?tiktok\.com$/i',
                'https://www.tiktok.com/oembed',
                'Public TikTok metadata is available. Direct video downloading is restricted without authorized platform access.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'instagram', 'Instagram', 'restricted',
                '/^(?:www\.|m\.)?(?:instagram\.com|instagr\.am)$/i',
                null,
                'Instagram requires Meta/Instagram Graph API authorization or an authenticated session. Unauthenticated media scraping is restricted.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'facebook', 'Facebook', 'restricted',
                '/^(?:www\.|m\.|web\.|fb\.)?(?:facebook\.com|fb\.watch|fb\.com)$/i',
                null,
                'Facebook requires Meta Graph API authorization for permitted public content. Unauthenticated or private media extraction is restricted.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'threads', 'Threads', 'restricted',
                '/^(?:www\.)?threads\.net$/i',
                null,
                'Threads requires official Threads API authorization. Unauthenticated media extraction is restricted.'
            ),
            new SocialPlatformAdapter(
                $urlSecurity, $httpClient, $ffmpeg, $formatSelection,
                'snapchat', 'Snapchat', 'restricted',
                '/^(?:www\.|story\.|t\.)?snapchat\.com$/i',
                null,
                'Snapchat media is restricted to public Spotlight metadata where exposed; private stories and protected media are not accessible.'
            ),
            // Direct media URLs checked last (also serves as fallback when Content-Type is video/audio/image)
            new DirectMediaAdapter($urlSecurity, $httpClient, $ffmpeg, $formatSelection),
        ];
    }

    /**
     * @return array<int, PlatformAdapterInterface>
     */
    public function all(): array
    {
        return $this->adapters;
    }

    public function detect(string $url): ?PlatformAdapterInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->matches($url)) {
                return $adapter;
            }
        }
        return null;
    }
}
