<?php

namespace App\Http\Middleware;

use App\Cms\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /ar/... pages are Arabic (right-to-left); every other URL is English. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::ofPath($request->getPathInfo());

        // Form posts (demo / quote forms) carry the page language in a hidden field.
        if (! $request->isMethod('GET') && $request->input('lang') === 'ar') {
            $locale = 'ar';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
