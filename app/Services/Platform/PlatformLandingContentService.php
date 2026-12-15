<?php

namespace App\Services\Platform;

class PlatformLandingContentService
{
    public static function forPage(array $page): array
    {
        $slug = $page['slug'];
        $platformSlug = $page['platform_slug'];

        $meta = self::platformProfiles()[$slug] ?? self::defaultProfile($page);

        $brand = 'Akaria Innovations';
        $label = $meta['label'];
        $isInstagram = $platformSlug === 'instagram';

        $why = [
            [
                'icon' => 'zap',
                'title' => 'Fast Analysis & Download',
                'desc' => "Analyze {$label} links quickly and start downloading permitted streams or converting formats without extra steps.",
            ],
            [
                'icon' => 'smartphone',
                'title' => 'Support for All Devices',
                'desc' => 'Works smoothly on Android, iPhone, iPad, Windows, macOS, and Linux directly in any modern browser.',
            ],
            [
                'icon' => 'sparkles',
                'title' => 'High-Quality Output',
                'desc' => 'Select from the available resolutions, codecs, and audio bitrates provided by the source media.',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Privacy and Security',
                'desc' => "No account login required on {$brand}. Temporary server processing files auto-expire automatically.",
            ],
        ];

        $steps = [
            [
                'type' => 'step_copy',
                'title' => 'Copy the URL',
                'desc' => $meta['step_copy'],
            ],
            [
                'type' => 'step_paste',
                'title' => 'Paste the Link',
                'desc' => "Return to {$brand}, click the Paste button or paste the {$label} link into the input bar, and click Get Media.",
            ],
            [
                'type' => 'step_download',
                'title' => 'Download',
                'desc' => $meta['step_download'],
            ],
        ];

        $alternative = [
            'title' => "Alternative Way to Process {$label} Media",
            'intro' => "If you already have a direct media stream URL or a locally saved {$label} clip, you can use {$brand}'s direct downloader and browser-based conversion tools:",
            'steps' => [
                "Use the one-click Paste button in the {$brand} input bar above to analyze any supported link without manual typing.",
                'For direct .mp4, .webm, or .mp3 links, use our <a href="' . url('/video-downloader.html') . '" class="text-[#7C22F5] font-semibold hover:underline">Direct Video Downloader</a> or <a href="' . url('/audio-downloader.html') . '" class="text-[#7C22F5] font-semibold hover:underline">Direct Audio Downloader</a>.',
                'Already saved a file on your device? Convert or compress it using <a href="' . url('/video-to-mp3.html') . '" class="text-[#7C22F5] font-semibold hover:underline">Video to MP3</a>, <a href="' . url('/video-converter.html') . '" class="text-[#7C22F5] font-semibold hover:underline">Video Converter</a>, or <a href="' . url('/image-converter.html') . '" class="text-[#7C22F5] font-semibold hover:underline">Image Studio</a>.',
            ],
        ];

        return [
            'label' => $label,
            'intro' => $meta['intro'],
            'steps' => $steps,
            'alternative' => $alternative,
            'why' => $why,
            'features_heading' => "{$brand} {$label} Features",
            'features_subtitle' => $meta['features_subtitle'],
            'features' => $meta['features'],
            'additional' => $meta['additional'],
            'faqs' => $meta['faqs'],
        ];
    }

    private static function platformProfiles(): array
    {
        $igFeatures = [
            [
                'type' => 'feat_video',
                'title' => 'Instagram Video Downloader',
                'desc' => 'Analyze permitted Instagram video posts and review available MP4 video streams with clear resolution and format details. Once downloaded, you can also remux or compress clips in our Video Converter.',
                'links' => [
                    ['label' => 'Instagram Downloader', 'url' => '/instagram-downloader.html'],
                    ['label' => 'Video Converter', 'url' => '/video-converter.html'],
                ],
            ],
            [
                'type' => 'feat_photo',
                'title' => 'Instagram Photo Downloader',
                'desc' => 'Retrieve high-clarity image metadata and permitted photo assets from authorized Instagram links. Need another format? Open Image Studio to convert JPG, PNG, WEBP, or AVIF privately in your browser.',
                'links' => [
                    ['label' => 'Instagram Photo Downloader', 'url' => '/instagram-photo-downloader.html'],
                    ['label' => 'Image Studio', 'url' => '/image-converter.html'],
                ],
            ],
            [
                'type' => 'feat_reels',
                'title' => 'Instagram Reels Downloader',
                'desc' => 'Inspect vertical Reels posts and access permitted video or audio streams when authorized. You can also extract clean audio tracks from your saved Reels using our built-in Video to MP3 converter.',
                'links' => [
                    ['label' => 'Instagram Reels Downloader', 'url' => '/instagram-reels-downloader.html'],
                    ['label' => 'Video to MP3', 'url' => '/video-to-mp3.html'],
                ],
            ],
            [
                'type' => 'feat_story',
                'title' => 'Instagram Story & Access Policy',
                'desc' => 'Akaria Innovations respects platform privacy settings and only processes publicly available or authorized Instagram media links—never bypassing private accounts.',
                'links' => [
                    ['label' => 'FAQ & Access Policy', 'url' => '/faq'],
                ],
            ],
            [
                'type' => 'feat_carousel',
                'title' => 'Instagram Carousel / Album Downloader',
                'desc' => 'Review multi-item Instagram carousel posts containing multiple photos or videos in one place, and optimize any downloaded images in our Image Compressor.',
                'links' => [
                    ['label' => 'Instagram Carousel Downloader', 'url' => '/instagram-carousel-downloader.html'],
                    ['label' => 'Image Compressor', 'url' => '/image-compressor.html'],
                ],
            ],
        ];

        $igAdditional = [
            'title' => 'Downloading Instagram Videos, Photos & Reels Responsibly',
            'paragraphs' => [
                'Akaria Innovations provides a clean, browser-based interface to inspect and download authorized Instagram media alongside built-in FFmpeg video, audio, and image conversion tools.',
                'Supported formats depend on the source media and typically include MP4 for videos/Reels and JPG or WEBP for photos, at the original resolution provided by the source without artificial upscaling.',
                'The web interface works across mobile browsers (iOS Safari, Android Chrome) and desktop browsers (Chrome, Firefox, Edge, Safari) without installing third-party software.',
                'Please download only content that you own, created, or have explicit permission from the rights holder to save and reuse.',
            ],
        ];

        $igFaqs = [
            [
                'q' => 'How to download Instagram videos, Reels, or photos?',
                'a' => 'Copy the link of an authorized Instagram post, Reel, or photo, paste it into the Akaria Innovations IG downloader input above, and click Get Media to inspect available formats or download.',
            ],
            [
                'q' => 'Can I download Instagram videos in HD (720p / 1080p) or original quality?',
                'a' => 'Yes, when a permitted video stream is available, Akaria Innovations provides the highest original resolution exposed by the source without adding any third-party watermark.',
            ],
            [
                'q' => 'How to convert Instagram videos to MP4 or extract audio?',
                'a' => 'Permitted Instagram video downloads save directly as MP4. If you have a saved clip in another format, use our built-in Video Converter (to MP4) or Video to MP3 audio extractor.',
            ],
            [
                'q' => 'What file formats does Instagram Downloader support?',
                'a' => 'Permitted videos and Reels save in universal MP4 format, while photos save in JPG or WEBP. You can also convert saved images to PNG or AVIF inside Image Studio.',
            ],
            [
                'q' => 'How to download Instagram Stories or Highlights?',
                'a' => 'Private Stories and protected accounts cannot be downloaded without official authorization. Akaria Innovations respects platform privacy and only processes authorized public content.',
            ],
            [
                'q' => 'Is Instagram Downloader free, safe, and available without login?',
                'a' => 'Yes. Akaria Innovations is free, browser-based, requires no Instagram login or registration, and keeps zero permanent copies of user files.',
            ],
            [
                'q' => 'Where are downloaded Instagram videos saved on Android, iPhone, PC, and Mac?',
                'a' => 'Files save to your browser’s default Downloads folder on PC/Mac and Android, or the Files app / Safari Downloads on iPhone and iPad.',
            ],
            [
                'q' => 'Is downloading Instagram videos legal and how can I download my own Instagram content?',
                'a' => 'Downloading your own Instagram videos, Reels, and photos for personal backup is generally permitted. Always ensure you own or have permission from the copyright holder before saving third-party media.',
            ],
        ];

        return [
            'instagram-downloader' => [
                'label' => 'Instagram',
                'intro' => [
                    'title' => 'Instagram Videos, Photos & Reels Downloader',
                    'desc' => 'Akaria Innovations is a free, browser-based IG and Insta media downloader that helps you inspect authorized Instagram post links and prepare permitted MP4 videos, JPG photos, Reels, and carousels on Android, iPhone, PC, and Mac—with no login or software installation.',
                ],
                'step_copy' => 'Open Instagram, find the post, Reel, or photo you have permission to save, tap Share or the menu icon, and copy the link.',
                'step_download' => 'Review the detected media preview and available MP4 or JPG formats, then click Download to save to your device.',
                'features_subtitle' => 'Explore all supported Instagram video, photo, Reels, and carousel workflows alongside built-in MP4 and image tools.',
                'features' => $igFeatures,
                'additional' => $igAdditional,
                'faqs' => $igFaqs,
            ],
            'instagram-reels-downloader' => [
                'label' => 'Instagram Reels',
                'intro' => [
                    'title' => 'Instagram Reels Downloader & MP4 / Audio Saver',
                    'desc' => 'Inspect authorized Instagram Reels links online, save vertical Reels videos in MP4 format with audio when permitted, and extract clean MP3 tracks with no added watermark.',
                ],
                'step_copy' => 'Open the Instagram Reel you are authorized to save, tap the Share icon, and choose Copy Link.',
                'step_download' => 'Inspect the Reel metadata and available MP4 stream, then download or extract audio with Video to MP3.',
                'features_subtitle' => 'Dedicated tools for vertical Reels MP4 downloads, Reels audio extraction, and mobile playback.',
                'features' => array_values(array_filter($igFeatures, fn ($f) => in_array($f['type'], ['feat_reels', 'feat_video'], true))),
                'additional' => [
                    'title' => 'Instagram Reels MP4 & Audio Guide',
                    'paragraphs' => [
                        'Instagram Reels are vertical short-form videos typically encoded in MP4 (H.264/AAC). Akaria Innovations preserves the original stream quality without adding third-party watermarks.',
                        'Need only the soundtrack or voiceover from your own saved Reel? Open Video to MP3 to convert any local MP4 Reel into MP3, M4A, or WAV in seconds.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'How to download Instagram Reels with audio?',
                        'a' => 'Paste the authorized Reel link into the input bar above and click Get Media. Permitted Reels streams include their original MP4 audio track.',
                    ],
                    [
                        'q' => 'How can I extract MP3 audio from a saved Instagram Reel?',
                        'a' => 'Once your Reel MP4 is saved, open our Video to MP3 tool to extract high-bitrate MP3, M4A, or WAV audio.',
                    ],
                    [
                        'q' => 'Does the Instagram Reels Downloader work on iPhone and Android?',
                        'a' => 'Yes. It runs directly in Safari on iPhone/iPad and Chrome on Android with no app download needed.',
                    ],
                ],
            ],
            'instagram-photo-downloader' => [
                'label' => 'Instagram Photos',
                'intro' => [
                    'title' => 'Instagram Photo & Image Downloader Online',
                    'desc' => 'Analyze authorized Instagram photo and picture posts by link, save original-quality JPG images, and convert or resize pictures between JPG, PNG, WEBP, and AVIF in Image Studio.',
                ],
                'step_copy' => 'Open the Instagram photo post, tap the three-dot menu or Share button, and copy the post URL.',
                'step_download' => 'Preview the detected photo details and save the image or open it in Image Studio for resizing and compression.',
                'features_subtitle' => 'Built for crisp Instagram picture retrieval, format conversion, and client-side image editing.',
                'features' => array_values(array_filter($igFeatures, fn ($f) => in_array($f['type'], ['feat_photo', 'feat_carousel'], true))),
                'additional' => [
                    'title' => 'Instagram Photo Formats & Image Studio',
                    'paragraphs' => [
                        'Instagram photos are typically delivered in JPG or WEBP format at the original uploaded resolution.',
                        'With Akaria Innovations Image Studio, you can convert saved Instagram images to PNG, WEBP, or AVIF, crop aspect ratios, or compress file size privately in your browser.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'How to save Instagram photos online by link?',
                        'a' => 'Copy the authorized Instagram photo post URL, paste it into the bar above, and click Get Media to preview and download the image.',
                    ],
                    [
                        'q' => 'Can I convert a downloaded Instagram photo to PNG or WEBP?',
                        'a' => 'Yes. Open our client-side Image Studio to convert between JPG, PNG, WEBP, and AVIF without server uploads.',
                    ],
                ],
            ],
            'instagram-carousel-downloader' => [
                'label' => 'Instagram Carousel',
                'intro' => [
                    'title' => 'Instagram Carousel & Album Gallery Downloader',
                    'desc' => 'Inspect multi-slide Instagram carousel and album posts containing multiple photos or videos, and compress or resize exported gallery images directly in your browser.',
                ],
                'step_copy' => 'Navigate to the Instagram carousel or album post you are authorized to save and copy its share link.',
                'step_download' => 'Preview the carousel items detected by the analyzer and download permitted media files.',
                'features_subtitle' => 'Handle multi-photo albums and mixed video carousels with clean previews.',
                'features' => array_values(array_filter($igFeatures, fn ($f) => in_array($f['type'], ['feat_carousel', 'feat_photo', 'feat_video'], true))),
                'additional' => [
                    'title' => 'Downloading Multiple Instagram Photos & Albums',
                    'paragraphs' => [
                        'Instagram carousel posts combine multiple photos or short video clips into a single swipeable album.',
                        'After saving authorized album photos, you can batch-resize, rename, or compress them together in Image Studio and export as a ZIP archive.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Can I download multiple Instagram photos from a carousel post?',
                        'a' => 'Yes, when a public or authorized carousel post exposes multiple items, each detected slide is listed for preview and download.',
                    ],
                    [
                        'q' => 'Can I compress multiple downloaded album photos at once?',
                        'a' => 'Yes. Image Studio supports batch compression and ZIP download directly in your browser.',
                    ],
                ],
            ],
            'reddit-downloader' => [
                'label' => 'Reddit',
                'intro' => [
                    'title' => 'Reddit Video (with Audio), Image & Gallery Downloader',
                    'desc' => 'Download public Reddit v.redd.it videos with automatically merged audio, i.redd.it images, and multi-image galleries cleanly in MP4 or image formats.',
                ],
                'step_copy' => 'Open the public Reddit post, click Share, and copy the post URL (reddit.com or redd.it).',
                'step_download' => 'Choose your preferred video quality (with merged audio) or gallery image and click Download.',
                'features_subtitle' => 'Built specifically for Reddit v.redd.it DASH video+audio merging and galleries.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Reddit Video + Audio Merger',
                        'desc' => 'Reddit separates video and audio streams on v.redd.it. Akaria Innovations automatically merges them with FFmpeg into a single playable MP4.',
                        'links' => [['label' => 'Video Converter', 'url' => '/video-converter.html']],
                    ],
                    [
                        'type' => 'feat_carousel',
                        'title' => 'Reddit Gallery & Image Downloader',
                        'desc' => 'Preview and download individual high-resolution images from public i.redd.it posts and multi-image Reddit galleries.',
                        'links' => [['label' => 'Image Studio', 'url' => '/image-converter.html']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Extract Audio from Reddit Clips',
                        'desc' => 'Need just the audio from a saved Reddit video? Convert it to MP3, M4A, or WAV using our built-in audio extractor.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'How Reddit Video Merging & Formats Work',
                    'paragraphs' => [
                        'Reddit hosts high-resolution videos on v.redd.it using separate video and audio tracks. Downloading the raw video alone often results in a silent clip.',
                        'Akaria Innovations fetches both permitted streams and merges them using FFmpeg into a standard MP4 file compatible with iPhone, Android, Windows, and macOS.',
                        'Only download public Reddit content that you own or have permission to save.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Does Reddit video download include sound?',
                        'a' => 'Yes. When a public v.redd.it video has an audio track, Akaria Innovations merges the video and audio streams automatically using FFmpeg.',
                    ],
                    [
                        'q' => 'Can I download Reddit multi-image galleries?',
                        'a' => 'Yes. Public Reddit gallery posts are parsed so you can preview and download the images.',
                    ],
                    [
                        'q' => 'What output format is used for Reddit videos?',
                        'a' => 'Merged Reddit videos are delivered as standard MP4 files for universal playback.',
                    ],
                ],
            ],
            'vimeo-downloader' => [
                'label' => 'Vimeo',
                'intro' => [
                    'title' => 'Public Vimeo Video Analyzer & Downloader',
                    'desc' => 'Analyze permitted public Vimeo video links, preview thumbnails and metadata, and download available progressive MP4 resolutions.',
                ],
                'step_copy' => 'Open the public Vimeo video page and copy the URL from your browser or the Share button.',
                'step_download' => 'Select from the available public Vimeo resolutions and click Download to save the MP4 file.',
                'features_subtitle' => 'Clean resolution selection and format conversion for permitted Vimeo videos.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Multiple Vimeo Resolutions',
                        'desc' => 'View available progressive MP4 qualities exposed by public Vimeo video configurations and pick the resolution you need.',
                        'links' => [['label' => 'Video Compressor', 'url' => '/video-compressor.html']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Convert Vimeo Clips to MP3',
                        'desc' => 'Extract clean audio from downloaded Vimeo talks or music videos using our Video to MP3 tool.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'Vimeo Compatibility & Permissions',
                    'paragraphs' => [
                        'Private, password-protected, or domain-restricted Vimeo videos cannot be downloaded without creator authorization.',
                        'For permitted public Vimeo links, Akaria Innovations displays available resolutions so you can save MP4 files for offline viewing.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Can I download password-protected Vimeo videos?',
                        'a' => 'No. Akaria Innovations only processes public, permitted Vimeo videos and does not bypass privacy or domain restrictions.',
                    ],
                    [
                        'q' => 'What formats are available for Vimeo?',
                        'a' => 'Available public progressive streams are offered in MP4 format, and you can convert saved files using Video Converter.',
                    ],
                ],
            ],
            'dailymotion-downloader' => [
                'label' => 'Dailymotion',
                'intro' => [
                    'title' => 'Dailymotion Video Metadata & Stream Downloader',
                    'desc' => 'Retrieve authorized Dailymotion video metadata, preview thumbnails, and download permitted streams directly in your browser.',
                ],
                'step_copy' => 'Copy the public Dailymotion video URL (dailymotion.com/video/... or dai.ly/...).',
                'step_download' => 'Choose an available quality option from the analyzer results and click Download.',
                'features_subtitle' => 'Fast metadata inspection and stream downloading for public Dailymotion videos.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Dailymotion Stream Selection',
                        'desc' => 'Inspect public Dailymotion metadata and download permitted video streams cleanly.',
                        'links' => [['label' => 'Video Converter', 'url' => '/video-converter.html']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Audio Extraction',
                        'desc' => 'Convert saved Dailymotion videos to MP3, M4A, or WAV with FFmpeg.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'Dailymotion Download Details',
                    'paragraphs' => [
                        'Supports standard dailymotion.com and short dai.ly links for permitted public videos.',
                        'Always respect creator rights and Dailymotion terms when saving content.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Do short dai.ly links work?',
                        'a' => 'Yes, both standard dailymotion.com/video/ URLs and dai.ly short links are recognized.',
                    ],
                    [
                        'q' => 'Can I convert the downloaded video to MP3?',
                        'a' => 'Yes, use our Video to MP3 tool after saving the video file.',
                    ],
                ],
            ],
            'youtube-downloader' => [
                'label' => 'YouTube',
                'intro' => [
                    'title' => 'YouTube Media Analyzer & Metadata Preview',
                    'desc' => 'Inspect YouTube video titles, author details, and high-resolution thumbnails via official oEmbed, plus authorized public streams where configured.',
                ],
                'step_copy' => 'Copy a public YouTube watch or Shorts URL from your browser or the Share button.',
                'step_download' => 'Review the video metadata, thumbnail, and any available authorized stream options.',
                'features_subtitle' => 'Reliable oEmbed metadata, thumbnail previews, and local FFmpeg media tools.',
                'features' => [
                    [
                        'type' => 'feat_photo',
                        'title' => 'YouTube Thumbnail Preview',
                        'desc' => 'Retrieve high-resolution YouTube video thumbnails and convert or resize them in Image Studio.',
                        'links' => [['label' => 'Image Studio', 'url' => '/image-converter.html']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Local Video & Audio Conversion',
                        'desc' => 'Have an authorized local video file? Convert it to MP3, M4A, or MP4 using our FFmpeg media tools.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'YouTube Metadata & Responsible Usage',
                    'paragraphs' => [
                        'Akaria Innovations retrieves public YouTube metadata via official oEmbed endpoints and supports authorized public streams where configured on the server.',
                        'Only download or process content you own or have permission from the copyright holder to use.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'What information does the YouTube analyzer show?',
                        'a' => 'It displays the video title, channel name, thumbnail preview, and any available authorized stream options.',
                    ],
                    [
                        'q' => 'Can I convert a saved video to MP3?',
                        'a' => 'Yes, our Video to MP3 converter extracts MP3, M4A, AAC, WAV, and FLAC audio from local video files.',
                    ],
                ],
            ],
            'pinterest-downloader' => [
                'label' => 'Pinterest',
                'intro' => [
                    'title' => 'Pinterest Pin & Image Downloader',
                    'desc' => 'Analyze public Pinterest pin URLs, preview pin images and metadata, and download or convert images in JPG, PNG, WEBP, or AVIF.',
                ],
                'step_copy' => 'Open a public Pinterest pin, tap Share, and copy the pin URL (pinterest.com/pin/... or pin.it/...).',
                'step_download' => 'Preview the pin image and click Download, or open it in Image Studio to resize or convert formats.',
                'features_subtitle' => 'Clean pin image retrieval and format conversion in your browser.',
                'features' => [
                    [
                        'type' => 'feat_photo',
                        'title' => 'High-Clarity Pin Images',
                        'desc' => 'Inspect public Pinterest pins and save original-quality JPG/PNG images when available.',
                        'links' => [['label' => 'Image Studio', 'url' => '/image-converter.html']],
                    ],
                    [
                        'type' => 'feat_video',
                        'title' => 'Video Pin Support',
                        'desc' => 'Where public video streams are exposed on a pin, preview and download the MP4 clip.',
                        'links' => [['label' => 'Video Converter', 'url' => '/video-converter.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'Pinterest Formats & Image Tools',
                    'paragraphs' => [
                        'Pinterest pins are typically served as JPG or WEBP images, or MP4 for video pins.',
                        'Use Image Studio to convert pins to PNG, WEBP, or AVIF, or compress them for web use.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Do pin.it short links work?',
                        'a' => 'Yes, both full pinterest.com/pin/ links and pin.it short URLs are supported by the analyzer.',
                    ],
                    [
                        'q' => 'Can I convert a downloaded Pinterest image to PNG or WEBP?',
                        'a' => 'Yes, use our client-side Image Studio to convert and resize images privately.',
                    ],
                ],
            ],
            'twitter-downloader' => [
                'label' => 'X / Twitter',
                'intro' => [
                    'title' => 'X (Twitter) Post Metadata & Media Analyzer',
                    'desc' => 'Inspect public X / Twitter post metadata via official oEmbed endpoints and convert your own local clips with built-in FFmpeg tools.',
                ],
                'step_copy' => 'Copy the URL of a public X / Twitter post (x.com/... or twitter.com/...).',
                'step_download' => 'View the post metadata returned by official oEmbed or use our local Video Converter for saved clips.',
                'features_subtitle' => 'Official oEmbed post inspection paired with client-side & FFmpeg media tools.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Official oEmbed Inspection',
                        'desc' => 'Retrieves public post author and embed metadata cleanly without bypassing X/Twitter access controls.',
                        'links' => [['label' => 'FAQ & Access Policy', 'url' => '/faq']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Local Video & Audio Tools',
                        'desc' => 'Convert, compress, or extract MP3 audio from your own video files using our Media Tools.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'X / Twitter Integration Scope',
                    'paragraphs' => [
                        'X / Twitter restricts direct unauthenticated media downloads. Akaria Innovations uses official oEmbed metadata endpoints for public posts.',
                        'For local MP4, MOV, or WEBM files you already own, our FFmpeg tools work immediately.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'What does the X / Twitter analyzer support?',
                        'a' => 'It inspects public post metadata via official oEmbed endpoints and respects X/Twitter platform restrictions.',
                    ],
                ],
            ],
            'tiktok-downloader' => [
                'label' => 'TikTok',
                'intro' => [
                    'title' => 'TikTok Video Metadata & oEmbed Analyzer',
                    'desc' => 'Inspect public TikTok video titles, creator info, and thumbnails via official TikTok oEmbed, and convert local videos in your browser.',
                ],
                'step_copy' => 'Copy a public TikTok video link from the Share menu.',
                'step_download' => 'View the verified oEmbed metadata and thumbnail preview.',
                'features_subtitle' => 'Transparent oEmbed inspection and built-in FFmpeg conversion utilities.',
                'features' => [
                    [
                        'type' => 'feat_reels',
                        'title' => 'Official TikTok oEmbed Metadata',
                        'desc' => 'Cleanly inspects public TikTok post titles, creator handles, and thumbnails using TikTok’s official oEmbed API.',
                        'links' => [['label' => 'FAQ & Access Policy', 'url' => '/faq']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Convert Local Clips to MP3',
                        'desc' => 'Extract MP3 or M4A audio from your own saved vertical video clips using Video to MP3.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'TikTok Access & Compatibility',
                    'paragraphs' => [
                        'Akaria Innovations does not claim watermark removal or unauthorized scraping of protected TikTok streams.',
                        'You can inspect public oEmbed metadata and use our built-in Video Compressor or Video to MP3 tools for your own clips.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Does Akaria Innovations remove TikTok watermarks?',
                        'a' => 'No. We do not make unsupported watermark-removal claims; we provide official oEmbed inspection and local media conversion tools.',
                    ],
                ],
            ],
            'facebook-downloader' => [
                'label' => 'Facebook',
                'intro' => [
                    'title' => 'Facebook Media Information & Graph API Policy',
                    'desc' => 'Learn how Facebook media authorization works on Akaria Innovations and use our built-in Video, Audio, and Image tools for your own files.',
                ],
                'step_copy' => 'Paste a supported public media URL or open our built-in media tools for local files.',
                'step_download' => 'Review integration details or convert local MP4, MOV, and image files directly.',
                'features_subtitle' => 'Transparent platform policy and full local FFmpeg & Image Studio support.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Facebook Graph API Compliance',
                        'desc' => 'Akaria Innovations respects Meta platform permissions and never bypasses private Facebook account or group restrictions.',
                        'links' => [['label' => 'FAQ & Access Policy', 'url' => '/faq']],
                    ],
                    [
                        'type' => 'feat_photo',
                        'title' => 'Convert & Compress Local Media',
                        'desc' => 'Process your own videos and photos locally with Video Converter, Video Compressor, and Image Studio.',
                        'links' => [['label' => 'Image Studio', 'url' => '/image-converter.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'Facebook Media Access Policy',
                    'paragraphs' => [
                        'Protected or private Facebook videos and posts require official Meta authorization.',
                        'For any video or photo files you already own, Akaria Innovations provides fast conversion and compression tools.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Why are private Facebook videos not downloadable?',
                        'a' => 'Akaria Innovations respects Meta access controls and never bypasses login walls or private group permissions.',
                    ],
                ],
            ],
            'video-downloader' => [
                'label' => 'Direct Video URL',
                'intro' => [
                    'title' => 'Direct Video URL Downloader & Converter',
                    'desc' => 'Analyze, preview, and download direct MP4, WEBM, MKV, and MOV video URLs with HTTP Range streaming and optional FFmpeg conversion.',
                ],
                'step_copy' => 'Copy a direct public video URL ending in .mp4, .webm, .mkv, or .mov.',
                'step_download' => 'Preview the video stream and download it directly or convert it to another format.',
                'features_subtitle' => 'Built for direct CDN video links, remuxing, and audio extraction.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Direct MP4, WEBM, MKV & MOV',
                        'desc' => 'Safely validates direct video URLs with SSRF protection, previews metadata, and streams or downloads cleanly.',
                        'links' => [['label' => 'Video Converter', 'url' => '/video-converter.html']],
                    ],
                    [
                        'type' => 'feat_audio',
                        'title' => 'Extract Audio Tracks',
                        'desc' => 'Convert any direct or local video file into MP3, M4A, WAV, FLAC, or OPUS audio.',
                        'links' => [['label' => 'Video to MP3', 'url' => '/video-to-mp3.html']],
                    ],
                ],
                'additional' => [
                    'title' => 'Direct Video Security & Formats',
                    'paragraphs' => [
                        'All external URLs undergo strict SSRF validation to block private IP ranges and unsafe protocols.',
                        'Supports MP4, WEBM, MKV, and MOV playback and conversion.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'What direct video formats are supported?',
                        'a' => 'Direct MP4, WEBM, MKV, and MOV URLs are supported for analysis, preview, and download.',
                    ],
                ],
            ],
            'audio-downloader' => [
                'label' => 'Direct Audio URL',
                'intro' => [
                    'title' => 'Direct Audio URL Downloader & Converter',
                    'desc' => 'Analyze, preview, and download direct MP3, M4A, WAV, FLAC, OGG, and OPUS audio URLs or convert between audio formats.',
                ],
                'step_copy' => 'Copy a direct public audio URL (.mp3, .m4a, .wav, .flac, .ogg, .opus).',
                'step_download' => 'Preview the audio track and download it directly or convert it to your target format.',
                'features_subtitle' => 'Clean direct audio downloading, bitrate compression, and format conversion.',
                'features' => [
                    [
                        'type' => 'feat_audio',
                        'title' => 'MP3, M4A, WAV, FLAC & OPUS',
                        'desc' => 'Inspect direct audio links, check codec and duration details, and save or convert tracks cleanly.',
                        'links' => [
                            ['label' => 'Audio Converter', 'url' => '/audio-converter.html'],
                            ['label' => 'Audio Compressor', 'url' => '/audio-compressor.html'],
                        ],
                    ],
                ],
                'additional' => [
                    'title' => 'Direct Audio Formats & Metadata',
                    'paragraphs' => [
                        'Supports common lossless and lossy audio formats including WAV, FLAC, MP3, M4A, AAC, OGG, and OPUS.',
                        'Use Audio Metadata Viewer to inspect sample rate, channels, and bitrate.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Can I convert a direct WAV or FLAC URL to MP3?',
                        'a' => 'Yes, you can download the file and convert it using our Audio Format Converter.',
                    ],
                ],
            ],
            'image-downloader' => [
                'label' => 'Direct Image URL',
                'intro' => [
                    'title' => 'Direct Image URL Downloader & Client-Side Image Studio',
                    'desc' => 'Analyze and download direct JPG, PNG, WEBP, and AVIF image URLs safely with SSRF validation, then resize, crop, compress, or convert formats locally in Image Studio.',
                ],
                'step_copy' => 'Copy a direct public image URL ending in .jpg, .jpeg, .png, .webp, or .avif.',
                'step_download' => 'Preview the image dimensions and file size, then download it or open it in Image Studio.',
                'features_subtitle' => 'Direct image URL retrieval paired with browser-based resizing, cropping, and format conversion.',
                'features' => [
                    [
                        'type' => 'feat_photo',
                        'title' => 'JPG, PNG, WEBP & AVIF URL Downloader',
                        'desc' => 'Safely inspects direct CDN image links and downloads original-quality photos without server-side permanent storage.',
                        'links' => [
                            ['label' => 'Image Studio', 'url' => '/image-converter.html'],
                            ['label' => 'Image Compressor', 'url' => '/image-compressor.html'],
                        ],
                    ],
                ],
                'additional' => [
                    'title' => 'Direct Image Formats & Client-Side Editing',
                    'paragraphs' => [
                        'Supports direct JPG, PNG, WEBP, and AVIF image URLs with MIME-type verification and SSRF protection.',
                        'For batch resizing, EXIF removal, cropping, and format conversion, use our 100% client-side Image Studio.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'How do I download an image from a direct URL?',
                        'a' => 'Paste the direct .jpg, .png, .webp, or .avif image URL into the input bar above and click Get Media to preview and download it.',
                    ],
                    [
                        'q' => 'Can I convert a downloaded image to WEBP or PNG?',
                        'a' => 'Yes. Open our client-side Image Studio to convert, resize, crop, or compress images privately in your browser.',
                    ],
                ],
            ],
            'soundcloud-downloader' => [
                'label' => 'SoundCloud',
                'intro' => [
                    'title' => 'SoundCloud Track Metadata & Audio Workflow',
                    'desc' => 'Inspect public SoundCloud track titles, artist names, and artwork via official oEmbed, and convert or compress your own local audio files to MP3, M4A, WAV, or FLAC.',
                ],
                'step_copy' => 'Copy a public SoundCloud track URL from your browser or the Share button.',
                'step_download' => 'View the track metadata and artwork preview via official oEmbed, or convert your own local audio in Audio Converter.',
                'features_subtitle' => 'Official SoundCloud oEmbed metadata inspection plus built-in FFmpeg audio conversion tools.',
                'features' => [
                    [
                        'type' => 'feat_audio',
                        'title' => 'Official SoundCloud oEmbed Metadata',
                        'desc' => 'Cleanly inspects public track titles, creator profiles, and cover artwork without bypassing SoundCloud access controls.',
                        'links' => [
                            ['label' => 'Audio Converter', 'url' => '/audio-converter.html'],
                            ['label' => 'Audio Compressor', 'url' => '/audio-compressor.html'],
                        ],
                    ],
                ],
                'additional' => [
                    'title' => 'SoundCloud Integration Scope & Audio Tools',
                    'paragraphs' => [
                        'Public SoundCloud oEmbed metadata is supported; direct audio stream downloading requires authorized API/extractor configuration.',
                        'For your own local MP3, WAV, FLAC, M4A, or OGG tracks, our Audio Converter and Audio Compressor run directly with FFmpeg.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'What does the SoundCloud analyzer support?',
                        'a' => 'It retrieves public track metadata and cover artwork via official SoundCloud oEmbed. Direct stream downloading requires authorized extractor configuration.',
                    ],
                    [
                        'q' => 'Can I convert my own audio files between MP3, WAV, and FLAC?',
                        'a' => 'Yes. Use our Audio Format Converter to convert between MP3, M4A, AAC, WAV, FLAC, OGG, and OPUS.',
                    ],
                ],
            ],
            'threads-downloader' => [
                'label' => 'Threads',
                'intro' => [
                    'title' => 'Threads Media & Post Access Information',
                    'desc' => 'Learn about Meta Threads API authorization requirements for social posts and use Akaria Innovations’ built-in Video, Audio, and Image tools for your own local files.',
                ],
                'step_copy' => 'Paste a supported public media link or open our built-in Video, Audio, or Image tools for local files.',
                'step_download' => 'Review platform authorization status or process your own MP4, MOV, and JPG/PNG files locally.',
                'features_subtitle' => 'Transparent Threads API policy and full local media conversion support.',
                'features' => [
                    [
                        'type' => 'feat_video',
                        'title' => 'Threads API Compliance',
                        'desc' => 'Akaria Innovations respects Meta platform permissions and privacy settings for Threads posts, and provides local conversion tools for your own files.',
                        'links' => [
                            ['label' => 'Video Converter', 'url' => '/video-converter.html'],
                            ['label' => 'Image Studio', 'url' => '/image-converter.html'],
                        ],
                    ],
                ],
                'additional' => [
                    'title' => 'Threads Privacy & Local Media Tools',
                    'paragraphs' => [
                        'Threads media extraction requires official Meta Threads API authorization.',
                        'You can still convert, resize, and compress your own videos and photos anytime using Image Studio and our FFmpeg Media Tools.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Why are Threads posts marked as restricted?',
                        'a' => 'Meta requires official Threads API authorization for programmatic media access; Akaria Innovations does not bypass platform authentication.',
                    ],
                ],
            ],
            'snapchat-downloader' => [
                'label' => 'Snapchat',
                'intro' => [
                    'title' => 'Snapchat Spotlight & Media Access Policy',
                    'desc' => 'Understand Snapchat public Spotlight metadata behavior and privacy protections, and convert your own saved vertical clips or photos with Akaria Innovations.',
                ],
                'step_copy' => 'Paste a public Snapchat Spotlight link or open our local Video and Image tools for files you already own.',
                'step_download' => 'Review public metadata where exposed or convert your own MP4/JPG files in your browser.',
                'features_subtitle' => 'Respectful Snapchat privacy compliance paired with local FFmpeg & Image Studio tools.',
                'features' => [
                    [
                        'type' => 'feat_reels',
                        'title' => 'Snapchat Privacy & Spotlight Scope',
                        'desc' => 'Private Snapchat stories and protected media are restricted. Only publicly exposed Spotlight metadata is inspected where permitted.',
                        'links' => [
                            ['label' => 'Video to MP3', 'url' => '/video-to-mp3.html'],
                            ['label' => 'Video Compressor', 'url' => '/video-compressor.html'],
                        ],
                    ],
                ],
                'additional' => [
                    'title' => 'Snapchat Media Limitations & Responsible Use',
                    'paragraphs' => [
                        'Akaria Innovations never bypasses Snapchat private story protections or ephemeral media controls.',
                        'For videos or images you saved from your own account, use our Video Compressor, Video to MP3, or Image Studio tools.',
                    ],
                ],
                'faqs' => [
                    [
                        'q' => 'Can I download private Snapchat stories?',
                        'a' => 'No. Private Snapchat stories and protected user media are restricted and cannot be accessed without authorization.',
                    ],
                ],
            ],
        ];
    }

    private static function defaultProfile(array $page): array
    {
        return [
            'label' => $page['h1'],
            'intro' => [
                'title' => $page['h1'],
                'desc' => $page['seo_description'],
            ],
            'step_copy' => 'Copy the authorized public media link you want to analyze.',
            'step_download' => 'Select an available format and click Download.',
            'features_subtitle' => 'Explore supported workflows and built-in media tools.',
            'features' => [],
            'additional' => [
                'title' => 'Supported Formats & Responsible Usage',
                'paragraphs' => [
                    'Only download or process media you own or have permission from the copyright holder to use.',
                ],
            ],
            'faqs' => [],
        ];
    }
}
