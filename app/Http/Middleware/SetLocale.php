<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Set application locale from session (defaults to Indonesian in browser, English in tests).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = app()->runningUnitTests() ? 'en' : 'id';
        $locale = session('locale', $defaultLocale);

        if (in_array($locale, ['en', 'id'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
