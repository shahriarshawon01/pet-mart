<?php

namespace App\Modules\Matrimony\Http\Controllers;

use App\Core\Http\ApiResponse;
use App\Models\User;
use App\Modules\Matrimony\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Sanctum\PersonalAccessToken;

abstract class MatrimonyController extends Controller
{
    use ApiResponse;

    /** The signed-in member's profile, or a 409 telling the app to create one first. */
    protected function me(Request $request): Profile
    {
        $profile = Profile::where('user_id', $request->user()->id)->first();
        abort_unless($profile, 409, 'Create your profile first.');

        if (! $profile->last_active_at || $profile->last_active_at->lt(now()->subMinutes(10))) {
            $profile->forceFill(['last_active_at' => now()])->saveQuietly();
        }

        return $profile;
    }

    /** For public routes: the member behind a valid matrimony token, if any. */
    protected function optionalUser(Request $request): ?User
    {
        $user = auth('sanctum')->user();
        $token = $user?->currentAccessToken();

        return $token instanceof PersonalAccessToken && in_array('site:matrimony', (array) $token->abilities, true) && $user->status ? $user : null;
    }

    protected function optionalProfile(Request $request): ?Profile
    {
        $user = $this->optionalUser($request);

        return $user ? Profile::where('user_id', $user->id)->first() : null;
    }

    protected function findByCode(string $code): Profile
    {
        return Profile::where('profile_code', $code)->firstOrFail();
    }
}
