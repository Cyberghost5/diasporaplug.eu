<?php

namespace App\Http\Middleware;

use App\Services\LocaleService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $resolved = LocaleService::resolve($request);

        App::setLocale($resolved['locale']);
        $request->attributes->set('locale_meta', $resolved);

        return $next($request);
    }
}
