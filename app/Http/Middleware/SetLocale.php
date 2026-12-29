<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uses the language of the user, or the language a guest chose. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()->locale ?? $request->session()->get('locale');

        if (in_array($locale, config('app.available_locales'), true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
