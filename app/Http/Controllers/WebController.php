<?php

namespace App\Http\Controllers;

use App\Services\Platform\PlatformLandingContentService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WebController extends Controller
{
    private function platformList(): Collection
    {
        return collect(config('platforms.items', []))
            ->sortBy('sort_order')
            ->values()
            ->map(fn (array $item) => (object) $item);
    }

    public function home(): View
    {
        return view('pages.home', [
            'platforms' => $this->platformList(),
            'seoTitle' => 'All-in-One Media Downloader, Image & PDF Studio | Akaria Innovations',
            'seoDescription' => 'Download authorized videos and audio, edit and convert images in Image Studio, and organize or edit PDFs privately in your browser.',
        ]);
    }

    public function platformPage(string $slug): View
    {
        $pages = $this->platformPageCatalog();
        abort_unless(isset($pages[$slug]), 404);
        $page = $pages[$slug];
        $platforms = $this->platformList();
        $platform = $platforms->firstWhere('slug', $page['platform_slug']);

        return view('tools.downloaders.' . $slug, [
            'page' => $page,
            'platform' => $platform,
            'platforms' => $platforms,
            'landing' => PlatformLandingContentService::forPage($page),
            'seoTitle' => $page['seo_title'],
            'seoDescription' => $page['seo_description'],
        ]);
    }

    public function toolPage(string $slug): View
    {
        $tools = $this->toolCatalog();
        abort_unless(isset($tools[$slug]), 404);

        $tool = $tools[$slug];
        $op = $tool['operation'];
        if (in_array($op, ['convert_image', 'compress_image'], true)) {
            $view = 'tools.image.' . $slug;
        } elseif (in_array($op, ['extract_audio', 'convert_video', 'compress_video', 'remove_audio', 'replace_audio'], true)) {
            $view = 'tools.video.' . $slug;
        } elseif (in_array($op, ['convert_audio', 'compress_audio'], true)) {
            $view = 'tools.audio.' . $slug;
        } else {
            $view = 'tools.utility.' . $slug;
        }

        return view($view, [
            'tool' => $tool,
            'allTools' => $tools,
            'seoTitle' => $tool['seo_title'],
            'seoDescription' => $tool['seo_description'],
        ]);
    }

    public function staticPage(string $slug): View
    {
        abort_unless(in_array($slug, ['faq', 'about', 'contact', 'privacy-policy', 'terms-and-conditions', 'copyright-policy'], true), 404);
        $titles = [
            'faq' => 'Frequently Asked Questions — Akaria Innovations',
            'about' => 'About Akaria Innovations — Media, Image & PDF Tools',
            'contact' => 'Contact Akaria Innovations — Support & Inquiries',
            'privacy-policy' => 'Privacy Policy — Zero Permanent Storage | Akaria Innovations',
            'terms-and-conditions' => 'Terms and Conditions — Akaria Innovations',
            'copyright-policy' => 'Copyright & DMCA Policy — Akaria Innovations',
        ];
        $descriptions = [
            'faq' => 'Answers to common questions about client-side processing, supported media platforms, FFmpeg conversion, and temporary storage.',
            'about' => 'Learn about Akaria Innovations and our privacy-first Media Downloader, Image Studio, and 38-tool client-side PDF Studio.',
            'contact' => 'Contact Akaria Innovations for technical support, enterprise inquiries, or DMCA copyright notices.',
            'privacy-policy' => 'Read our Privacy Policy: client-side Image and PDF tools never upload files, and temporary media processing auto-expires.',
            'terms-and-conditions' => 'Review the Terms and Conditions for responsible, authorized media downloading and document processing.',
            'copyright-policy' => 'Read Akaria Innovations Copyright and DMCA Policy regarding authorized media usage and automatic file expiration.',
        ];

        return view('pages.static', [
            'pageSlug' => $slug,
            'seoTitle' => $titles[$slug],
            'seoDescription' => $descriptions[$slug],
        ]);
    }

    public static function toolCatalog(): array
    {
        return [
            'video-to-mp3' => ['slug' => 'video-to-mp3', 'title' => 'Video to MP3 Converter', 'description' => 'Extract high-quality MP3 audio from your video files using FFmpeg.', 'operation' => 'extract_audio', 'accept' => 'video/*', 'formats' => ['mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'], 'default_format' => 'mp3', 'mode' => 'convert', 'seo_title' => 'Video to MP3 Converter — Akaria Innovations', 'seo_description' => 'Convert MP4, WEBM, MKV, and MOV videos to MP3, M4A, or WAV audio cleanly.'],
            'video-audio-editor' => ['slug' => 'video-audio-editor', 'title' => 'Video Audio Remover & Adder', 'description' => 'Upload a video to mute/remove its audio track, or add and replace it with a custom audio file.', 'operation' => 'remove_audio', 'accept' => 'video/*', 'formats' => ['mp4', 'mkv', 'mov', 'webm'], 'default_format' => 'mp4', 'mode' => 'video_audio_edit', 'seo_title' => 'Remove or Add Audio to Video Online — Akaria Innovations', 'seo_description' => 'Mute videos by removing audio, or add and replace background audio in MP4, MKV, MOV, and WEBM files privately.'],
            'video-converter' => ['slug' => 'video-converter', 'title' => 'Video Format Converter', 'description' => 'Convert or remux videos between MP4, WEBM, MKV, and MOV without unnecessary re-encoding.', 'operation' => 'convert_video', 'accept' => 'video/*', 'formats' => ['mp4', 'webm', 'mkv', 'mov'], 'default_format' => 'mp4', 'mode' => 'convert', 'seo_title' => 'Online Video Converter — Akaria Innovations', 'seo_description' => 'Convert videos to MP4, WEBM, MKV, or MOV with FFmpeg.'],
            'mp4-converter' => ['slug' => 'mp4-converter', 'title' => 'MP4 Converter', 'description' => 'Convert any compatible video file to universal MP4 (H.264/AAC) with faststart.', 'operation' => 'convert_video', 'accept' => 'video/*', 'formats' => ['mp4', 'mkv', 'mov', 'webm'], 'default_format' => 'mp4', 'mode' => 'convert', 'seo_title' => 'MP4 Converter — Akaria Innovations', 'seo_description' => 'Convert video files to MP4 format quickly.'],
            'webm-to-mp4' => ['slug' => 'webm-to-mp4', 'title' => 'WEBM to MP4 Converter', 'description' => 'Convert WEBM videos into widely compatible MP4 files.', 'operation' => 'convert_video', 'accept' => '.webm,video/webm', 'formats' => ['mp4', 'mkv', 'mov'], 'default_format' => 'mp4', 'mode' => 'convert', 'seo_title' => 'WEBM to MP4 Converter — Akaria Innovations', 'seo_description' => 'Convert WEBM to MP4 cleanly using FFmpeg.'],
            'mov-to-mp4' => ['slug' => 'mov-to-mp4', 'title' => 'MOV to MP4 Converter', 'description' => 'Remux or convert Apple QuickTime MOV files into MP4.', 'operation' => 'convert_video', 'accept' => '.mov,video/quicktime', 'formats' => ['mp4', 'mkv', 'webm'], 'default_format' => 'mp4', 'mode' => 'convert', 'seo_title' => 'MOV to MP4 Converter — Akaria Innovations', 'seo_description' => 'Convert MOV to MP4 without losing quality.'],
            'audio-converter' => ['slug' => 'audio-converter', 'title' => 'Audio Format Converter', 'description' => 'Convert audio files between MP3, M4A, AAC, WAV, FLAC, OGG, and OPUS.', 'operation' => 'convert_audio', 'accept' => 'audio/*', 'formats' => ['mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'], 'default_format' => 'mp3', 'mode' => 'convert', 'seo_title' => 'Audio Converter — Akaria Innovations', 'seo_description' => 'Convert audio files between MP3, WAV, FLAC, AAC, OGG, and OPUS.'],
            'video-compressor' => ['slug' => 'video-compressor', 'title' => 'Video Compressor', 'description' => 'Reduce video file size using controlled CRF encoding and optional resolution scaling.', 'operation' => 'compress_video', 'accept' => 'video/*', 'formats' => ['mp4', 'webm', 'mkv'], 'default_format' => 'mp4', 'mode' => 'compress_video', 'seo_title' => 'Video Compressor — Akaria Innovations', 'seo_description' => 'Compress MP4 and WEBM videos to reduce file size.'],
            'audio-compressor' => ['slug' => 'audio-compressor', 'title' => 'Audio Compressor', 'description' => 'Reduce audio file size by adjusting output bitrate.', 'operation' => 'compress_audio', 'accept' => 'audio/*', 'formats' => ['mp3', 'm4a', 'opus', 'ogg'], 'default_format' => 'mp3', 'mode' => 'compress_audio', 'seo_title' => 'Audio Compressor — Akaria Innovations', 'seo_description' => 'Compress MP3, M4A, and OPUS audio files.'],
            'image-converter' => ['slug' => 'image-converter', 'title' => 'Image Format Converter', 'description' => 'Convert images between JPG, PNG, WEBP, and AVIF.', 'operation' => 'convert_image', 'accept' => 'image/*', 'formats' => ['png', 'jpg', 'webp', 'avif'], 'default_format' => 'webp', 'mode' => 'convert_image', 'seo_title' => 'Image Converter — Akaria Innovations', 'seo_description' => 'Convert images between JPG, PNG, WEBP, and AVIF.'],
            'jpg-to-png' => ['slug' => 'jpg-to-png', 'title' => 'JPG to PNG Converter', 'description' => 'Convert JPEG images into lossless PNG format.', 'operation' => 'convert_image', 'accept' => '.jpg,.jpeg,image/jpeg', 'formats' => ['png', 'webp', 'avif'], 'default_format' => 'png', 'mode' => 'convert_image', 'seo_title' => 'JPG to PNG Converter — Akaria Innovations', 'seo_description' => 'Convert JPG images to PNG online.'],
            'png-to-jpg' => ['slug' => 'png-to-jpg', 'title' => 'PNG to JPG Converter', 'description' => 'Convert PNG images into lightweight JPG files.', 'operation' => 'convert_image', 'accept' => '.png,image/png', 'formats' => ['jpg', 'webp', 'avif'], 'default_format' => 'jpg', 'mode' => 'convert_image', 'seo_title' => 'PNG to JPG Converter — Akaria Innovations', 'seo_description' => 'Convert PNG images to JPG online.'],
            'webp-converter' => ['slug' => 'webp-converter', 'title' => 'WEBP Image Converter', 'description' => 'Convert images to or from modern WEBP format.', 'operation' => 'convert_image', 'accept' => 'image/*', 'formats' => ['webp', 'png', 'jpg', 'avif'], 'default_format' => 'webp', 'mode' => 'convert_image', 'seo_title' => 'WEBP Converter — Akaria Innovations', 'seo_description' => 'Convert JPG and PNG images to WEBP.'],
            'avif-converter' => ['slug' => 'avif-converter', 'title' => 'AVIF Image Converter', 'description' => 'Convert images to next-generation AVIF format.', 'operation' => 'convert_image', 'accept' => 'image/*', 'formats' => ['avif', 'webp', 'png', 'jpg'], 'default_format' => 'avif', 'mode' => 'convert_image', 'seo_title' => 'AVIF Converter — Akaria Innovations', 'seo_description' => 'Convert images to AVIF format cleanly.'],
            'image-compressor' => ['slug' => 'image-compressor', 'title' => 'Image Compressor', 'description' => 'Compress JPG, WEBP, and AVIF images while preserving visual clarity.', 'operation' => 'compress_image', 'accept' => 'image/*', 'formats' => ['webp', 'jpg', 'avif', 'png'], 'default_format' => 'webp', 'mode' => 'compress_image', 'seo_title' => 'Image Compressor — Akaria Innovations', 'seo_description' => 'Compress images online to reduce file size.'],
            'thumbnail-downloader' => ['slug' => 'thumbnail-downloader', 'title' => 'Thumbnail Downloader', 'description' => 'Paste any supported media URL on the home downloader to preview and download its authorized thumbnail.', 'operation' => 'url_redirect', 'accept' => '', 'formats' => [], 'default_format' => '', 'mode' => 'url_redirect', 'seo_title' => 'Thumbnail Downloader — Akaria Innovations', 'seo_description' => 'Extract and download authorized media thumbnails.'],
            'video-metadata-viewer' => ['slug' => 'video-metadata-viewer', 'title' => 'Video Metadata Viewer', 'description' => 'Inspect codec, resolution, frame rate, bitrate, and container details using FFprobe.', 'operation' => 'inspect', 'accept' => 'video/*', 'formats' => [], 'default_format' => '', 'mode' => 'inspect', 'seo_title' => 'Video Metadata Viewer — Akaria Innovations', 'seo_description' => 'Inspect video technical metadata with FFprobe.'],
            'audio-metadata-viewer' => ['slug' => 'audio-metadata-viewer', 'title' => 'Audio Metadata Viewer', 'description' => 'Inspect audio codec, sample rate, channels, and bitrate using FFprobe.', 'operation' => 'inspect', 'accept' => 'audio/*', 'formats' => [], 'default_format' => '', 'mode' => 'inspect', 'seo_title' => 'Audio Metadata Viewer — Akaria Innovations', 'seo_description' => 'Inspect audio technical metadata with FFprobe.'],
        ];
    }

    public static function platformPageCatalog(): array
    {
        return [
            'reddit-downloader' => [
                'slug' => 'reddit-downloader', 'platform_slug' => 'reddit',
                'h1' => 'Reddit Video Downloader with Audio & Image Saver',
                'seo_title' => 'Reddit Video Downloader with Sound (MP4) — Akaria Innovations',
                'seo_description' => 'Download public Reddit v.redd.it videos with merged audio in MP4, plus i.redd.it images and galleries online across mobile and desktop.',
            ],
            'vimeo-downloader' => [
                'slug' => 'vimeo-downloader', 'platform_slug' => 'vimeo',
                'h1' => 'Vimeo Video Downloader Online',
                'seo_title' => 'Vimeo Video Downloader Online (MP4) — Akaria Innovations',
                'seo_description' => 'Analyze and download permitted public Vimeo videos in available MP4 resolutions directly in your browser with no software installation.',
            ],
            'dailymotion-downloader' => [
                'slug' => 'dailymotion-downloader', 'platform_slug' => 'dailymotion',
                'h1' => 'Dailymotion Video Downloader Online',
                'seo_title' => 'Dailymotion Video Downloader (MP4) — Akaria Innovations',
                'seo_description' => 'Analyze public Dailymotion video URLs and dai.ly links to preview metadata and download permitted MP4 video streams online.',
            ],
            'youtube-downloader' => [
                'slug' => 'youtube-downloader', 'platform_slug' => 'youtube',
                'h1' => 'YouTube Video & Metadata Analyzer',
                'seo_title' => 'YouTube Video Analyzer & Metadata Preview — Akaria Innovations',
                'seo_description' => 'Inspect public YouTube video metadata, thumbnails via official oEmbed, and authorized streams where configured on Akaria Innovations.',
            ],
            'soundcloud-downloader' => [
                'slug' => 'soundcloud-downloader', 'platform_slug' => 'soundcloud',
                'h1' => 'SoundCloud Track & Metadata Analyzer',
                'seo_title' => 'SoundCloud Audio & Track Analyzer — Akaria Innovations',
                'seo_description' => 'Inspect public SoundCloud track metadata via official oEmbed and convert your own local audio files to MP3, M4A, or WAV.',
            ],
            'pinterest-downloader' => [
                'slug' => 'pinterest-downloader', 'platform_slug' => 'pinterest',
                'h1' => 'Pinterest Image, Video & Pin Downloader',
                'seo_title' => 'Pinterest Video & Image Downloader — Akaria Innovations',
                'seo_description' => 'Analyze public Pinterest pin URLs and pin.it links to preview and save permitted pin images and videos in JPG or MP4.',
            ],
            'twitter-downloader' => [
                'slug' => 'twitter-downloader', 'platform_slug' => 'twitter',
                'h1' => 'X (Twitter) Post & Media Analyzer',
                'seo_title' => 'X / Twitter Video & Post Analyzer — Akaria Innovations',
                'seo_description' => 'Inspect public X (Twitter) post metadata via official oEmbed and process your own MP4, GIF, or audio clips with built-in FFmpeg tools.',
            ],
            'tiktok-downloader' => [
                'slug' => 'tiktok-downloader', 'platform_slug' => 'tiktok',
                'h1' => 'TikTok Video Metadata & oEmbed Analyzer',
                'seo_title' => 'TikTok Video Analyzer & oEmbed Preview — Akaria Innovations',
                'seo_description' => 'Inspect public TikTok video titles, creator info, and thumbnails via official oEmbed, plus convert your own saved clips to MP4 or MP3.',
            ],
            'instagram-downloader' => [
                'slug' => 'instagram-downloader', 'platform_slug' => 'instagram',
                'h1' => 'Instagram Downloader — Videos, Reels & Photos',
                'seo_title' => 'Instagram Downloader (Videos, Reels & Photos) — Akaria Innovations',
                'seo_description' => 'Analyze authorized Instagram video, Reels, photo, and carousel links in your browser, with Graph API compliance and local MP4/JPG tools.',
            ],
            'instagram-reels-downloader' => [
                'slug' => 'instagram-reels-downloader', 'platform_slug' => 'instagram',
                'h1' => 'Instagram Reels Downloader & Audio Tool',
                'seo_title' => 'Instagram Reels Downloader & MP3 Converter — Akaria Innovations',
                'seo_description' => 'Inspect authorized Instagram Reels URLs and convert your own saved Reels clips to MP4 or MP3 audio in your browser.',
            ],
            'instagram-photo-downloader' => [
                'slug' => 'instagram-photo-downloader', 'platform_slug' => 'instagram',
                'h1' => 'Instagram Photo Downloader & Image Studio',
                'seo_title' => 'Instagram Photo Downloader & Converter — Akaria Innovations',
                'seo_description' => 'Analyze authorized Instagram photo posts and convert or resize your saved JPG, PNG, WEBP, and AVIF images in Image Studio.',
            ],
            'instagram-carousel-downloader' => [
                'slug' => 'instagram-carousel-downloader', 'platform_slug' => 'instagram',
                'h1' => 'Instagram Carousel & Album Downloader',
                'seo_title' => 'Instagram Carousel & Album Downloader — Akaria Innovations',
                'seo_description' => 'Inspect multi-slide Instagram carousel and album posts where authorized, and optimize downloaded images in your browser.',
            ],
            'facebook-downloader' => [
                'slug' => 'facebook-downloader', 'platform_slug' => 'facebook',
                'h1' => 'Facebook Video & Reels Downloader Guide',
                'seo_title' => 'Facebook Video & Reels Guide — Akaria Innovations',
                'seo_description' => 'Learn how Facebook public media permissions work and convert your own MP4 videos or photos locally on Akaria Innovations.',
            ],
            'threads-downloader' => [
                'slug' => 'threads-downloader', 'platform_slug' => 'threads',
                'h1' => 'Threads Media & Post Guide',
                'seo_title' => 'Threads Video & Photo Guide — Akaria Innovations',
                'seo_description' => 'Learn about Threads public media access and process your own video, audio, and image files securely in your browser.',
            ],
            'snapchat-downloader' => [
                'slug' => 'snapchat-downloader', 'platform_slug' => 'snapchat',
                'h1' => 'Snapchat Spotlight & Media Information',
                'seo_title' => 'Snapchat Spotlight & Media Info — Akaria Innovations',
                'seo_description' => 'Review Snapchat public Spotlight metadata support, privacy restrictions, and local video/image conversion tools on Akaria Innovations.',
            ],
            'video-downloader' => [
                'slug' => 'video-downloader', 'platform_slug' => 'direct_video',
                'h1' => 'Direct Video URL Downloader (MP4, WEBM, MKV)',
                'seo_title' => 'Direct Video URL Downloader Online (MP4) — Akaria Innovations',
                'seo_description' => 'Analyze, preview, and download direct MP4, WEBM, MKV, and MOV video URLs online with SSRF protection and FFmpeg conversion.',
            ],
            'audio-downloader' => [
                'slug' => 'audio-downloader', 'platform_slug' => 'direct_audio',
                'h1' => 'Direct Audio URL Downloader (MP3, WAV, FLAC)',
                'seo_title' => 'Direct Audio URL Downloader Online (MP3) — Akaria Innovations',
                'seo_description' => 'Analyze, preview, and download direct MP3, M4A, WAV, FLAC, OGG, and OPUS audio URLs online with bitrate conversion.',
            ],
            'image-downloader' => [
                'slug' => 'image-downloader', 'platform_slug' => 'direct_image',
                'h1' => 'Direct Image URL Downloader (JPG, PNG, WEBP)',
                'seo_title' => 'Direct Image URL Downloader & Converter — Akaria Innovations',
                'seo_description' => 'Download direct JPG, PNG, WEBP, and AVIF image URLs safely and convert, resize, or compress them in Image Studio.',
            ],
        ];
    }
}
