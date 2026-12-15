<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('lang')
            ?? $request->session()->get('locale')
            ?? $request->cookie('rdh_locale')
            ?? config('app.locale', 'bn');

        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale', 'bn');
        }

        if ($request->query('lang') && in_array($request->query('lang'), self::SUPPORTED, true)) {
            $request->session()->put('locale', $locale);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
