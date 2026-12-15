<?php

namespace App\Services\Platform;

interface PlatformAdapterInterface
{
    public function getSlug(): string;

    public function getName(): string;

    /**
     * Returns 'supported', 'limited', or 'restricted'.
     */
    public function getDefaultIntegrationStatus(): string;

    public function matches(string $url): bool;

    public function normalizeUrl(string $url): string;

    public function extractMediaId(string $url): ?string;

    public function analyze(string $url): MediaMetadataDTO;
}
