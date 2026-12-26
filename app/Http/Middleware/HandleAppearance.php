<?php

namespace App\Http\Middleware;

use App\Branding\BrandAssetUrls;
use App\Theme\ThemeCss;
use App\Theme\ThemeResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share('appearance', $request->cookie('appearance') ?? 'system');
        View::share('brandThemeCss', app(ThemeCss::class)->render(app(ThemeResolver::class)->resolve($request)));
        View::share('faviconUrl', app(BrandAssetUrls::class)->faviconHref());

        return $next($request);
    }
}
