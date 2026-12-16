<?php

namespace App\Core\Sites\Middleware;

use App\Core\Sites\Site;
use App\Core\Sites\SiteContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `site:<key>` on a route group fixes the site for that group (module routes).
 * `site` without a key (admin shared endpoints) reads the site from the X-Site header, default site otherwise.
 */
class SetSite
{
    public function __construct(private SiteContext $context) {}

    public function handle(Request $request, Closure $next, ?string $key = null): Response
    {
        $key ??= $request->header(config('platform.admin_site_header')) ?: config('platform.default_site');

        $site = Site::where('key', $key)->first();
        if (! $site || ! $site->status) {
            return response()->json(['status' => false, 'message' => 'Unknown or inactive site.'], 404);
        }

        $this->context->set($site);

        return $next($request);
    }
}
