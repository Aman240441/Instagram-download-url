<?php

namespace Tests\Feature;

use App\Services\Media\FfmpegService;
use App\Services\Platform\PlatformRegistry;
use App\Services\Security\UrlSecurityService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MediaGrabTest extends TestCase
{
    public function test_web_pages_and_seo_routes_render_cleanly(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('All-in-One Media Downloader');
        $this->get('/pdf-tools')->assertStatus(200)->assertSee('All your PDF tools in one place');
        $this->get('/merge-pdf')->assertStatus(301)->assertRedirect('/merge-pdf.html');
        $this->get('/merge-pdf.html')->assertStatus(200)->assertSee('Merge PDF');
        $this->get('/split-pdf.html')->assertStatus(200)->assertSee('Split PDF');
        $this->get('/compress-pdf.html')->assertStatus(200)->assertSee('Compress PDF');
        $this->get('/image-to-pdf.html')->assertStatus(200)->assertSee('Image to PDF');
        $this->get('/pdf-to-jpg.html')->assertStatus(200)->assertSee('PDF to JPG');
        $this->get('/edit-pdf.html')->assertStatus(200)->assertSee('Edit PDF');
        $this->get('/redact-pdf.html')->assertStatus(200)->assertSee('Permanently Redact PDF');
        $this->get('/view-pdf-info.html')->assertStatus(200)->assertSee('View PDF Info');
        $this->get('/supported-platforms')->assertStatus(404);
        $this->get('/video-to-mp3')->assertStatus(301)->assertRedirect('/video-to-mp3.html');
        $this->get('/video-to-mp3.html')->assertStatus(200)->assertSee('Video to MP3 Converter');
        $this->get('/video-metadata-viewer.html')->assertStatus(200)->assertSee('Video Metadata Viewer');
        $this->get('/instagram-downloader')->assertStatus(301)->assertRedirect('/instagram-downloader.html');
        $this->get('/instagram-downloader.html')->assertStatus(200)->assertSee('Instagram Videos, Photos & Reels Downloader');
        $this->get('/image-converter')->assertStatus(301)->assertRedirect('/image-converter.html');
        $this->get('/image-converter.html')->assertStatus(200)->assertSee('Image Studio');
        $this->get('/faq')->assertStatus(200)->assertSee('Frequently Asked Questions');
        $this->get('/sitemap.xml')->assertStatus(200)->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->get('/robots.txt')->assertStatus(200)->assertSee('Disallow: /api/');
    }

    public function test_ssrf_and_url_normalization_security(): void
    {
        $sec = app(UrlSecurityService::class);

        $blocked = [
            'http://127.0.0.1/video.mp4',
            'http://localhost/test.mp4',
            'http://169.254.169.254/latest/meta-data/',
            'http://10.0.0.5/internal.mp4',
            'http://192.168.1.10/secret.mp4',
            'file:///etc/passwd',
            'https://user:pass@example.com/video.mp4',
        ];

        foreach ($blocked as $badUrl) {
            try {
                $sec->validateAndAssertSafe($badUrl);
                $this->fail("Expected SSRF/validation exception for {$badUrl}");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $normalized = $sec->normalizeUrl('https://www.instagram.com/reel/ABC123/?utm_source=ig_web_copy_link&igshid=xyz&keep=1');
        $this->assertSame('https://www.instagram.com/reel/ABC123/?keep=1', $normalized);
    }

    public function test_platform_detection_covers_all_15_platforms(): void
    {
        $registry = app(PlatformRegistry::class);

        $cases = [
            'https://www.instagram.com/reel/C123/' => 'instagram',
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ' => 'youtube',
            'https://youtu.be/dQw4w9WgXcQ' => 'youtube',
            'https://www.pinterest.com/pin/123456/' => 'pinterest',
            'https://www.facebook.com/watch/?v=12345' => 'facebook',
            'https://x.com/user/status/12345' => 'twitter',
            'https://www.tiktok.com/@user/video/12345' => 'tiktok',
            'https://vimeo.com/76979871' => 'vimeo',
            'https://www.dailymotion.com/video/x8abcde' => 'dailymotion',
            'https://www.reddit.com/r/videos/comments/abc123/test/' => 'reddit',
            'https://www.threads.net/@user/post/xyz' => 'threads',
            'https://soundcloud.com/artist/track' => 'soundcloud',
            'https://www.snapchat.com/spotlight/xyz' => 'snapchat',
            'https://cdn.example.com/sample.mp4' => 'direct_video',
            'https://cdn.example.com/sample.mp3' => 'direct_audio',
            'https://cdn.example.com/sample.webp' => 'direct_image',
        ];

        foreach ($cases as $url => $expectedSlug) {
            $adapter = $registry->detect($url);
            $this->assertNotNull($adapter, "Failed to detect platform for {$url}");
            $this->assertSame($expectedSlug, $adapter->getSlug());
        }
    }

    public function test_api_health_and_platforms_and_ssrf_rejection(): void
    {
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('ffmpeg', 'available');

        $this->getJson('/api/v1/platforms')
            ->assertStatus(200)
            ->assertJsonCount(15, 'data');

        $this->postJson('/api/v1/media/analyze', ['url' => 'http://169.254.169.254/latest/meta-data/'])
            ->assertStatus(422);
    }

    public function test_real_ffmpeg_processing_and_upload_conversion_and_ffprobe_verification(): void
    {
        $ffmpegPath = (string) config('mediagrab.ffmpeg_path', 'ffmpeg');
        $tempDir = storage_path('app/temp/phpunit_test');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $sampleMp4 = $tempDir . DIRECTORY_SEPARATOR . 'sample.mp4';
        $samplePng = $tempDir . DIRECTORY_SEPARATOR . 'sample.png';

        // Generate a real 2-second 640x360 MP4 with sine audio using FFmpeg
        $genVideo = new Process([
            $ffmpegPath, '-y',
            '-f', 'lavfi', '-i', 'testsrc=duration=2:size=640x360:rate=30',
            '-f', 'lavfi', '-i', 'sine=frequency=440:duration=2',
            '-c:v', 'libx264', '-c:a', 'aac', '-shortest',
            $sampleMp4,
        ]);
        $genVideo->run();
        $this->assertTrue($genVideo->isSuccessful(), 'Failed to generate synthetic test MP4');

        // Generate a real PNG image
        $genImg = new Process([
            $ffmpegPath, '-y',
            '-f', 'lavfi', '-i', 'color=c=blue:s=320x240:d=1',
            '-frames:v', '1',
            $samplePng,
        ]);
        $genImg->run();
        $this->assertTrue($genImg->isSuccessful(), 'Failed to generate synthetic test PNG');

        // Test FFprobe inspection
        $ffmpeg = app(FfmpegService::class);
        $probe = $ffmpeg->probe($sampleMp4);
        $this->assertSame(640, $probe['video']['width']);
        $this->assertSame(360, $probe['video']['height']);
        $this->assertNotNull($probe['audio']);

        // Test Video-to-MP3 conversion via REST API (runs synchronously with QUEUE_CONNECTION=sync in phpunit)
        $uploadVideo = new UploadedFile($sampleMp4, 'sample.mp4', 'video/mp4', null, true);
        $convResp = $this->post('/api/v1/media/convert', [
            'file' => $uploadVideo,
            'operation' => 'extract_audio',
            'target_format' => 'mp3',
            'bitrate_kbps' => 192,
        ]);
        $convResp->assertStatus(202);
        $jobId = $convResp->json('data.job_id');

        $statusResp = $this->getJson("/api/v1/jobs/{$jobId}/status")->assertStatus(200);
        $this->assertSame('ready', $statusResp->json('data.status'));
        $downloadUrl = $statusResp->json('data.download_url');
        $this->assertNotEmpty($downloadUrl);

        $dlResp = $this->get($downloadUrl);
        $dlResp->assertStatus(200);

        // Test Image conversion (PNG -> WEBP)
        $uploadImg = new UploadedFile($samplePng, 'sample.png', 'image/png', null, true);
        $imgResp = $this->post('/api/v1/media/convert', [
            'file' => $uploadImg,
            'operation' => 'convert_image',
            'target_format' => 'webp',
            'quality' => 85,
        ])->assertStatus(202);
        $imgJobId = $imgResp->json('data.job_id');
        $this->getJson("/api/v1/jobs/{$imgJobId}/status")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ready');

        // Test Remove Audio from Video (Mute)
        $ffBin = config('mediagrab.ffmpeg_path', 'ffmpeg');
        $sampleMp4Mute = $tempDir . DIRECTORY_SEPARATOR . 'sample_mute.mp4';
        (new Process([$ffBin, '-y', '-f', 'lavfi', '-i', 'testsrc=duration=1:size=160x120:rate=10', '-f', 'lavfi', '-i', 'sine=frequency=440:duration=1', '-c:v', 'libx264', '-c:a', 'aac', $sampleMp4Mute]))->mustRun();
        $uploadMute = new UploadedFile($sampleMp4Mute, 'sample_mute.mp4', 'video/mp4', null, true);
        $muteResp = $this->post('/api/v1/media/convert', [
            'file' => $uploadMute,
            'operation' => 'remove_audio',
            'target_format' => 'mp4',
        ])->assertStatus(202);
        $muteJobId = $muteResp->json('data.job_id');
        $this->getJson("/api/v1/jobs/{$muteJobId}/status")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ready');

        // Test Add / Replace Audio in Video
        $sampleMp4Add = $tempDir . DIRECTORY_SEPARATOR . 'sample_add.mp4';
        (new Process([$ffBin, '-y', '-f', 'lavfi', '-i', 'testsrc=duration=1:size=160x120:rate=10', '-c:v', 'libx264', $sampleMp4Add]))->mustRun();
        $sampleMp3 = $tempDir . DIRECTORY_SEPARATOR . 'sample.mp3';
        (new Process([$ffBin, '-y', '-f', 'lavfi', '-i', 'sine=frequency=440:duration=1', $sampleMp3]))->mustRun();
        $uploadVidForAdd = new UploadedFile($sampleMp4Add, 'sample_add.mp4', 'video/mp4', null, true);
        $uploadAudio = new UploadedFile($sampleMp3, 'sample.mp3', 'audio/mpeg', null, true);
        $addResp = $this->post('/api/v1/media/convert', [
            'file' => $uploadVidForAdd,
            'audio_file' => $uploadAudio,
            'operation' => 'replace_audio',
            'target_format' => 'mp4',
        ])->assertStatus(202);
        $addJobId = $addResp->json('data.job_id');
        $this->getJson("/api/v1/jobs/{$addJobId}/status")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ready');

        // Test Video Audio Editor page renders
        $this->get('/video-audio-editor.html')->assertStatus(200)->assertSee('Remove Audio (Mute Video)');

        // Verify Admin routes are completely removed (404)
        $this->get('/admin')->assertStatus(404);
        $this->get('/admin/login')->assertStatus(404);

        // Cleanup test artifacts
        @unlink($sampleMp3);
        @unlink($sampleMp4Add);
        @unlink($sampleMp4Mute);
        @unlink($sampleMp4);
        @unlink($samplePng);
        @rmdir($tempDir);
    }

    public function test_blog_system_all_articles_seo_links_and_assets(): void
    {
        $this->get('/blog')->assertStatus(200)->assertSee('Guides, Tutorials');
        $this->get('/blog?category=pdf-guides')->assertStatus(200);
        $this->get('/blog?q=Merge')->assertStatus(200)->assertSee('Merge PDF');

        $articles = \App\Services\Blog\BlogRepository::all();
        $this->assertGreaterThanOrEqual(66, count($articles));

        $titles = [];
        $descs = [];
        foreach ($articles as $art) {
            $this->assertArrayNotHasKey($art['seo_title'], $titles, "Duplicate SEO title: {$art['seo_title']}");
            $this->assertArrayNotHasKey($art['meta_description'], $descs, "Duplicate meta desc: {$art['meta_description']}");
            $titles[$art['seo_title']] = true;
            $descs[$art['meta_description']] = true;

            $this->get('/blog/' . $art['slug'])
                ->assertStatus(200)
                ->assertSee('BlogPosting')
                ->assertSee('BreadcrumbList')
                ->assertSee('FAQPage')
                ->assertSee($art['tool_url']);

            $this->get($art['tool_url'])->assertStatus(200);
        }

        $first = reset($articles);
        $this->get('/blog/assets/' . $first['slug'] . '.svg')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('<sitemapindex', false)
            ->assertSee('/sitemaps/blog.xml');

        foreach (['main', 'media-tools', 'image-tools', 'pdf-tools', 'blog'] as $sec) {
            $this->get("/sitemaps/{$sec}.xml")
                ->assertStatus(200)
                ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        }

        $this->get('/llms.txt')->assertStatus(200)->assertSee('Akaria Innovations');
        $this->get('/api/v1/health')->assertStatus(200)->assertJsonPath('architecture', 'database-free');
        $this->get('/blog?q=Merge')->assertStatus(200)->assertSee('noindex, follow');
        $this->get('/non-existent-page-xyz')->assertStatus(404)->assertSee('Page Not Found');
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('Organization')
            ->assertSee('WebSite')
            ->assertDontSee('pdf-DnloWjiT', false);

        // Full-site crawl of every URL in all 5 XML sitemaps
        $totalCrawled = 0;
        foreach (['main', 'media-tools', 'image-tools', 'pdf-tools', 'blog'] as $sec) {
            $xml = $this->get("/sitemaps/{$sec}.xml")->assertStatus(200)->getContent();
            preg_match_all('/<loc>([^<]+)<\/loc>/', $xml, $matches);
            foreach ($matches[1] as $loc) {
                $path = parse_url($loc, PHP_URL_PATH) ?: '/';
                $this->get($path)
                    ->assertStatus(200)
                    ->assertSee('<link rel="canonical"', false)
                    ->assertSee('<h1', false)
                    ->assertSee('index, follow', false);
                $totalCrawled++;
            }
        }
        $this->assertGreaterThanOrEqual(135, $totalCrawled);

        // Sensitive file protection
        $this->get('/.env')->assertStatus(404);
    }
}
