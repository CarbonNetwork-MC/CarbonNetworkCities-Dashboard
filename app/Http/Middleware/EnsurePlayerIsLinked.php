<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends users without a linked player to the linking page. */
class EnsurePlayerIsLinked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->accountLink === null) {
            return redirect()->route('link.create');
        }

        return $next($request);
    }
}
