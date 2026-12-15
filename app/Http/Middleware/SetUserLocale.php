<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /**
     * Handle an incoming request by applying the user's preferred locale.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = ['ms', 'en'];
        $locale = $request->user()?->locale ?? session('locale', 'ms');

        if (! in_array($locale, $supported, true)) {
            $locale = 'ms';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
