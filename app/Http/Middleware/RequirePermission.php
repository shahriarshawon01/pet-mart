<?php

namespace App\Http\Middleware;

use App\Core\Admin\SiteAccess;
use App\Core\Sites\SiteContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard for the admin API: `->middleware('permission:moderation_approve')`.
 * Several names mean "any of these". Runs after the `admin` middleware, so the user is a signed-in admin.
 * Permission names come from ModuleSeeder (module name + "_" + action).
 * The admin must also be allowed the website the permission acts on (App\Core\Admin\SiteAccess).
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $site = app(SiteContext::class)->key();

        // Any one of the permissions, on a website this admin may use (a header cannot open another website).
        $allowed = $user && collect($permissions)->contains(fn (string $p) => SiteAccess::allows($user, $p, $site));

        if (! $allowed) {
            return response()->json([
                'status'  => 5000,
                'type'    => 'error',
                'message' => 'You do not have permission to do this.',
            ], 403);
        }

        return $next($request);
    }
}
