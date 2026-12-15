<?php

namespace App\Http\Controllers;

use App\Services\Blog\BlogRepository;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $today = '2026-12-11';
        $sitemaps = [
            ['loc' => url('/sitemaps/main.xml'), 'lastmod' => $today],
            ['loc' => url('/sitemaps/media-tools.xml'), 'lastmod' => $today],
            ['loc' => url('/sitemaps/image-tools.xml'), 'lastmod' => $today],
            ['loc' => url('/sitemaps/pdf-tools.xml'), 'lastmod' => $today],
            ['loc' => url('/sitemaps/blog.xml'), 'lastmod' => $today],
        ];

        $xml = view('seo.sitemap-index', ['sitemaps' => $sitemaps])->render();
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function subSitemap(string $section): Response
    {
        $today = '2026-12-11';
        $urls = [];

        if ($section === 'main') {
            $urls[] = ['loc' => url('/'), 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '1.0'];
            foreach (['/faq', '/about', '/contact', '/privacy-policy', '/terms-and-conditions', '/copyright-policy'] as $path) {
                $urls[] = ['loc' => url($path), 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'];
            }
        } elseif ($section === 'media-tools') {
            foreach (WebController::toolCatalog() as $slug => $tool) {
                if (!in_array($tool['operation'], ['convert_image', 'compress_image'], true)) {
                    $urls[] = ['loc' => url('/' . $slug . '.html'), 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.8'];
                }
            }
            foreach (WebController::platformPageCatalog() as $slug => $cfg) {
                $urls[] = ['loc' => url('/' . $slug . '.html'), 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.8'];
            }
        } elseif ($section === 'image-tools') {
            foreach (WebController::toolCatalog() as $slug => $tool) {
                if (in_array($tool['operation'], ['convert_image', 'compress_image'], true)) {
                    $urls[] = ['loc' => url('/' . $slug . '.html'), 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'];
                }
            }
        } elseif ($section === 'pdf-tools') {
            $urls[] = ['loc' => url('/pdf-tools'), 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'];
            foreach (array_keys(PdfController::catalog()) as $pdfSlug) {
                $urls[] = ['loc' => url('/' . $pdfSlug . '.html'), 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.8'];
            }
        } elseif ($section === 'blog') {
            $urls[] = ['loc' => url('/blog'), 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '0.9'];
            foreach (BlogRepository::all() as $art) {
                $urls[] = [
                    'loc' => url('/blog/' . $art['slug']),
                    'lastmod' => $art['updated_at'] ?? $today,
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }
        } else {
            abort(404);
        }

        $xml = view('seo.sitemap', ['urls' => $urls])->render();
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /api/',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /downloads/',
            'Disallow: /storage/',
            'Allow: /build/',
            'Allow: /images/',
            'Allow: /vendor/',
            'Allow: /',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(): Response
    {
        $lines = [
            '# Akaria Innovations — Media, Image & PDF Utility Suite',
            '',
            '> Free, privacy-first web utilities for authorized media analysis, client-side Image Studio, and client-side PDF Studio.',
            '',
            '## Core Sections',
            '- [All-in-One Media Downloader](' . url('/') . '): Analyze authorized media URLs, preview playback, and download Video+Audio, Video Only, or Audio Only.',
            '- [Image Studio](' . url('/image-converter.html') . '): Client-side image conversion (JPG, PNG, WEBP, AVIF, BMP, ICO), resizing, cropping, compression, and Before/After comparison.',
            '- [PDF Studio](' . url('/pdf-tools') . '): 38 client-side PDF tools (Merge, Split, Organize, Compress, Image to PDF, PDF to Image, Edit, Watermark, Redact, Unlock) powered by PDF.js and pdf-lib.',
            '- [Blog & Guides](' . url('/blog') . '): Educational documentation and step-by-step tutorials for all 66 functional tools.',
            '',
            '## Privacy & Limitations',
            '- Image Studio and PDF Studio process files locally in the user\'s browser with zero server uploads.',
            '- Restricted social platforms requiring login/DRM/Graph API authorization are not bypassed.',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
