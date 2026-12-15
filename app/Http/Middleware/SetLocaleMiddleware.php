<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('mediagrab.supported_locales', ['en' => []]));
        $locale = $request->query('lang') ?? session('mg_locale', 'en');

        if (!in_array($locale, $supported, true)) {
            $locale = 'en';
        }

        if ($request->has('lang')) {
            session(['mg_locale' => $locale]);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
