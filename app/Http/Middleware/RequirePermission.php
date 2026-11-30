<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard for the admin API: `->middleware('permission:moderation_approve')`.
 * Several names mean "any of these". Runs after the `admin` middleware, so the user is a signed-in admin.
 * Permission names come from ModuleSeeder (module name + "_" + action).
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission(...$permissions)) {
            return response()->json([
                'status'  => 5000,
                'type'    => 'error',
                'message' => 'You do not have permission to do this.',
            ], 403);
        }

        return $next($request);
    }
}
