<?php

namespace App\Http\Controllers;

use App\Services\Blog\BlogRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $all = array_values(BlogRepository::all());
        $category = (string) $request->query('category', 'all');
        $search = trim((string) $request->query('q', ''));

        $featured = array_values(array_filter($all, fn ($a) => !empty($a['featured'])));

        $filtered = array_values(array_filter($all, function ($a) use ($category, $search) {
            if ($category !== 'all' && $a['category'] !== $category) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower($a['title'] . ' ' . $a['tool_name'] . ' ' . $a['primary_keyword'] . ' ' . $a['meta_description']);
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            return true;
        }));

        $perPage = 12;
        $page = max(1, (int) $request->query('page', 1));
        $slice = array_slice($filtered, ($page - 1) * $perPage, $perPage);
        $paginator = new LengthAwarePaginator(
            $slice,
            count($filtered),
            $perPage,
            $page,
            ['path' => url('/blog'), 'query' => $request->query()]
        );

        return view('pages.blog.index', [
            'articles' => $paginator,
            'featured' => array_slice($featured, 0, 4),
            'categories' => BlogRepository::CATEGORIES,
            'activeCategory' => $category,
            'searchQuery' => $search,
            'totalCount' => count($all),
            'seoTitle' => 'Blog & Guides — Media, Image & PDF Tool Tutorials | Akaria Innovations',
            'seoDescription' => 'Step-by-step guides, format comparisons, privacy tips, and tutorials for all Media Downloader, Image Studio, and PDF Studio tools.',
        ]);
    }

    public function show(string $slug): View
    {
        $article = BlogRepository::findBySlug($slug);
        abort_unless($article !== null, 404);

        $all = array_values(BlogRepository::all());
        $related = array_values(array_filter($all, fn ($a) => $a['slug'] !== $slug && $a['category'] === $article['category']));
        if (count($related) < 4) {
            $more = array_values(array_filter($all, fn ($a) => $a['slug'] !== $slug && $a['category'] !== $article['category']));
            $related = array_merge($related, array_slice($more, 0, 4 - count($related)));
        }
        $related = array_slice($related, 0, 4);

        return view('pages.blog.show', [
            'article' => $article,
            'relatedArticles' => $related,
            'seoTitle' => $article['seo_title'],
            'seoDescription' => $article['meta_description'],
        ]);
    }

    public function asset(string $slug): Response
    {
        $article = BlogRepository::findBySlug($slug);
        abort_unless($article !== null, 404);

        $svg = view('pages.blog.featured-svg', ['article' => $article])->render();
        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
