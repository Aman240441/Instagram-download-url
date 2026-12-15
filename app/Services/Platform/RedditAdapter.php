<?php

namespace App\Services\Platform;

use App\Services\Media\FormatSelectionService;
use RuntimeException;

class RedditAdapter extends AbstractPlatformAdapter
{
    public function getSlug(): string
    {
        return 'reddit';
    }

    public function getName(): string
    {
        return 'Reddit';
    }

    public function getDefaultIntegrationStatus(): string
    {
        return 'supported';
    }

    public function matches(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/^(?:www\.|old\.|new\.)?(?:reddit\.com|redd\.it)$/i', $host);
    }

    public function extractMediaId(string $url): ?string
    {
        if (preg_match('#/comments/([a-z0-9]+)#i', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    public function analyze(string $url): MediaMetadataDTO
    {
        $normalized = $this->normalizeUrl($url);
        $headers = $this->httpClient->inspectHeaders($normalized);
        $finalUrl = $this->normalizeUrl($headers['final_url']);

        $jsonUrl = rtrim(strtok($finalUrl, '?') ?: $finalUrl, '/') . '.json';
        $resp = $this->httpClient->get($jsonUrl, ['Accept' => 'application/json'], 15);

        if ($resp['status'] === 404) {
            throw new RuntimeException('Reddit post was not found or has been deleted.');
        }
        if ($resp['status'] === 403 || $resp['status'] === 401) {
            $ytdlp = $this->tryYtdlpMetadata($finalUrl);
            if ($ytdlp) {
                return $this->buildDtoFromYtdlp($ytdlp, $finalUrl);
            }
            return new MediaMetadataDTO(
                platform: 'reddit',
                platformName: 'Reddit',
                mediaId: $this->extractMediaId($finalUrl),
                mediaType: 'video',
                title: 'Restricted Reddit Post',
                creator: null,
                thumbnailUrl: null,
                duration: null,
                width: null,
                height: null,
                aspectRatio: null,
                eligibility: 'restricted',
                eligibilityReason: 'This Reddit post is private, quarantined, or restricted.',
                normalizedUrl: $finalUrl,
            );
        }

        $data = json_decode($resp['body'], true);
        $post = $data[0]['data']['children'][0]['data'] ?? null;
        if (!is_array($post)) {
            throw new RuntimeException('Unable to parse Reddit post metadata.');
        }

        $title = (string) ($post['title'] ?? 'Reddit Media');
        $author = isset($post['author']) ? 'u/' . $post['author'] : null;
        $thumb = isset($post['thumbnail']) && filter_var($post['thumbnail'], FILTER_VALIDATE_URL) ? $post['thumbnail'] : null;

        // 1. Reddit Video (v.redd.it)
        $redditVideo = $post['secure_media']['reddit_video'] ?? $post['media']['reddit_video'] ?? null;
        if (is_array($redditVideo) && !empty($redditVideo['fallback_url'])) {
            $videoUrl = html_entity_decode((string) $redditVideo['fallback_url'], ENT_QUOTES);
            $height = isset($redditVideo['height']) ? (int) $redditVideo['height'] : null;
            $width = isset($redditVideo['width']) ? (int) $redditVideo['width'] : null;
            $duration = isset($redditVideo['duration']) ? (int) $redditVideo['duration'] : null;

            // Check if v.redd.it audio track exists
            $baseVideoUrl = preg_replace('#/DASH_\d+\.mp4.*$#', '', $videoUrl);
            $audioCandidates = [
                $baseVideoUrl . '/DASH_AUDIO_128.mp4',
                $baseVideoUrl . '/DASH_audio.mp4',
            ];
            $audioUrl = null;
            foreach ($audioCandidates as $candidate) {
                try {
                    $head = $this->httpClient->inspectHeaders($candidate, 6);
                    if ($head['status'] >= 200 && $head['status'] < 300) {
                        $audioUrl = $candidate;
                        break;
                    }
                } catch (\Throwable) {
                    // Try next
                }
            }

            $rawVideo = [[
                'id' => 'reddit_' . ($height ?? 'hd'),
                'quality_label' => FormatSelectionService::resolutionLabel($height),
                'width' => $width,
                'height' => $height,
                'fps' => 30,
                'codec' => 'h264',
                'has_video' => true,
                'has_audio' => false,
                'format' => 'mp4',
                'file_size' => null,
                'url' => $videoUrl,
            ]];

            $rawAudio = $audioUrl ? [[
                'id' => 'reddit_audio',
                'codec' => 'aac',
                'audio_bitrate' => 128,
                'url' => $audioUrl,
            ]] : [];

            $formats = $this->formatSelection->buildCategorizedFormats('video', $rawVideo, $rawAudio);

            return new MediaMetadataDTO(
                platform: 'reddit',
                platformName: 'Reddit',
                mediaId: (string) ($post['id'] ?? $this->extractMediaId($finalUrl)),
                mediaType: 'video',
                title: $title,
                creator: $author,
                thumbnailUrl: $thumb,
                duration: $duration,
                width: $width,
                height: $height,
                aspectRatio: MediaMetadataDTO::computeAspectRatio($width, $height),
                eligibility: 'supported',
                formats: $formats,
                audioStreams: $rawAudio,
                metadata: ['subreddit' => $post['subreddit_name_prefixed'] ?? null],
                normalizedUrl: $finalUrl,
            );
        }

        // 2. Reddit Gallery Carousel
        if (!empty($post['is_gallery']) && !empty($post['media_metadata'])) {
            $items = [];
            foreach ($post['media_metadata'] as $mediaId => $meta) {
                $srcUrl = $meta['s']['u'] ?? $meta['s']['mp4'] ?? null;
                if (!$srcUrl) {
                    continue;
                }
                $srcUrl = html_entity_decode((string) $srcUrl, ENT_QUOTES);
                $items[] = [
                    'id' => (string) $mediaId,
                    'type' => isset($meta['s']['mp4']) ? 'video' : 'image',
                    'url' => $srcUrl,
                    'thumbnail' => $srcUrl,
                    'width' => $meta['s']['x'] ?? null,
                    'height' => $meta['s']['y'] ?? null,
                ];
            }

            if (!empty($items)) {
                return new MediaMetadataDTO(
                    platform: 'reddit',
                    platformName: 'Reddit',
                    mediaId: (string) ($post['id'] ?? $this->extractMediaId($finalUrl)),
                    mediaType: 'carousel',
                    title: $title,
                    creator: $author,
                    thumbnailUrl: $items[0]['thumbnail'] ?? $thumb,
                    duration: null,
                    width: $items[0]['width'] ?? null,
                    height: $items[0]['height'] ?? null,
                    aspectRatio: MediaMetadataDTO::computeAspectRatio($items[0]['width'] ?? null, $items[0]['height'] ?? null),
                    eligibility: 'supported',
                    formats: ['video_audio' => [], 'video_only' => [], 'audio_only' => [], 'image' => []],
                    carouselItems: $items,
                    metadata: ['subreddit' => $post['subreddit_name_prefixed'] ?? null],
                    normalizedUrl: $finalUrl,
                );
            }
        }

        // 3. Direct Reddit Image (i.redd.it)
        $postUrl = (string) ($post['url_overridden_by_dest'] ?? $post['url'] ?? '');
        if ($postUrl && preg_match('/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i', $postUrl, $m)) {
            $ext = strtolower($m[1]);
            $formats = $this->formatSelection->buildCategorizedFormats('image', [], [], [
                'format' => $ext === 'jpeg' ? 'jpg' : $ext,
                'url' => $postUrl,
            ]);

            return new MediaMetadataDTO(
                platform: 'reddit',
                platformName: 'Reddit',
                mediaId: (string) ($post['id'] ?? $this->extractMediaId($finalUrl)),
                mediaType: 'image',
                title: $title,
                creator: $author,
                thumbnailUrl: $postUrl,
                duration: null,
                width: null,
                height: null,
                aspectRatio: null,
                eligibility: 'supported',
                formats: $formats,
                normalizedUrl: $finalUrl,
            );
        }

        return new MediaMetadataDTO(
            platform: 'reddit',
            platformName: 'Reddit',
            mediaId: (string) ($post['id'] ?? $this->extractMediaId($finalUrl)),
            mediaType: 'video',
            title: $title,
            creator: $author,
            thumbnailUrl: $thumb,
            duration: null,
            width: null,
            height: null,
            aspectRatio: null,
            eligibility: 'unavailable',
            eligibilityReason: 'This Reddit post does not contain downloadable Reddit-hosted video or image media.',
            normalizedUrl: $finalUrl,
        );
    }
}
