<?php

namespace App\Http\Middleware;

use App\Mail\ApplyMailSettings;
use App\Product\ApplyProductSettings;
use App\WebPush\ApplyWebPushSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyPlatformSettings
{
    public function __construct(
        private ApplyMailSettings $applyMailSettings,
        private ApplyProductSettings $applyProductSettings,
        private ApplyWebPushSettings $applyWebPushSettings,
    ) {}

    /**
     * Apply cached platform settings before the rest of the request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->applyProductSettings->apply();
        $this->applyMailSettings->apply();
        $this->applyWebPushSettings->apply();

        return $next($request);
    }
}
