<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'home'])->name('home');

// SEO routes
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemaps/{section}.xml', [SeoController::class, 'subSitemap'])
    ->where('section', 'main|media-tools|image-tools|pdf-tools|blog')
    ->name('sitemap.sub');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

// Static informational & legal pages
foreach (['faq', 'about', 'contact', 'privacy-policy', 'terms-and-conditions', 'copyright-policy'] as $staticSlug) {
    Route::get('/' . $staticSlug, fn () => app(WebController::class)->staticPage($staticSlug))->name('static.' . $staticSlug);
}

// Dedicated Media Tool routes (.html canonical + 301 redirect from legacy URL)
foreach (array_keys(WebController::toolCatalog()) as $toolSlug) {
    Route::get('/' . $toolSlug . '.html', fn () => app(WebController::class)->toolPage($toolSlug))->name('tool.' . $toolSlug);
    Route::redirect('/' . $toolSlug, '/' . $toolSlug . '.html', 301);
}

// Dedicated Platform landing routes (.html canonical + 301 redirect from legacy URL)
foreach (array_keys(WebController::platformPageCatalog()) as $platformSlug) {
    Route::get('/' . $platformSlug . '.html', fn () => app(WebController::class)->platformPage($platformSlug))->name('platform.' . $platformSlug);
    Route::redirect('/' . $platformSlug, '/' . $platformSlug . '.html', 301);
}

// Blog routes
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/assets/{slug}.svg', [BlogController::class, 'asset'])->name('blog.asset');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// PDF Studio routes (.html canonical + 301 redirect from legacy URL)
Route::get('/pdf-tools', [PdfController::class, 'index'])->name('pdf.studio');
foreach (array_keys(PdfController::catalog()) as $pdfSlug) {
    Route::get('/' . $pdfSlug . '.html', fn () => app(PdfController::class)->tool($pdfSlug))->name('pdf.' . $pdfSlug);
    Route::redirect('/' . $pdfSlug, '/' . $pdfSlug . '.html', 301);
}
