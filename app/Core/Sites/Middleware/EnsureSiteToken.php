<?php

namespace App\Core\Sites\Middleware;

use App\Core\Sites\SiteContext;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * For member APIs of a site (after auth:sanctum and site:<key>):
 *  - the token must have been issued for this site (ability "site:<key>"; a "*" token from another site is refused),
 *  - the account must be active and not banned on this site.
 */
class EnsureSiteToken
{
    public function __construct(private SiteContext $sites) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $site = $this->sites->current();

        if (! $token instanceof PersonalAccessToken || ! in_array('site:'.$site->key, (array) $token->abilities, true)) {
            return response()->json(['success' => false, 'message' => 'Please log in to this site.'], 401);
        }

        if (! $user->status || $user->isBannedOn($site)) {
            $token->delete();

            return response()->json(['success' => false, 'message' => 'Your account is not active on this site. Please contact support.', 'code' => 'ACCOUNT_BLOCKED'], 403);
        }

        return $next($request);
    }
}
