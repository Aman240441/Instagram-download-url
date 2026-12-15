<?php

namespace App\Services\Platform;

use App\Services\Security\SafeHttpClient;
use App\Services\Security\UrlSecurityService;
use InvalidArgumentException;
use RuntimeException;

class PlatformDetectionService
{
    public function __construct(
        private readonly PlatformRegistry $registry,
        private readonly UrlSecurityService $urlSecurity,
        private readonly SafeHttpClient $httpClient,
        private readonly DirectMediaAdapter $directMediaAdapter,
    ) {}

    public function resolveAdapter(string $url): PlatformAdapterInterface
    {
        $safeUrl = $this->urlSecurity->validateAndAssertSafe($url);
        $adapter = $this->registry->detect($safeUrl);

        if ($adapter === null) {
            // Check if URL points directly to a media Content-Type without file extension
            $headers = $this->httpClient->inspectHeaders($safeUrl, 10);
            $ct = $headers['content_type'] ?? '';
            if (str_starts_with($ct, 'video/') || str_starts_with($ct, 'audio/') || str_starts_with($ct, 'image/')) {
                $adapter = $this->directMediaAdapter;
            }
        }

        if ($adapter === null) {
            throw new InvalidArgumentException('Unsupported URL or platform. Please paste a supported media link or direct video/audio/image URL.');
        }

        $config = collect(config('platforms.items', []))->firstWhere('slug', $adapter->getSlug());
        if ($config && empty($config['is_enabled'])) {
            throw new RuntimeException("{$adapter->getName()} is currently disabled in configuration.");
        }

        return $adapter;
    }
}
