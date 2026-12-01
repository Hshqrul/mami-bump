<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the signed-in user's preferred locale. Only locales that have a lang
 * directory are accepted, so English can be switched on later by adding lang/en.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;

        if ($locale && is_dir(lang_path($locale))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
