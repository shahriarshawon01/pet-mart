<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Auth\OtpService;
use App\Core\Sites\SiteContext;
use App\Models\User;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Profile;
use App\Rules\BdMobile;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Phone + one-time code login (no password). New phone numbers become accounts on first verify,
 * after accepting the terms; existing PetMart accounts join the matrimony site the same way.
 */
class AuthController extends MatrimonyController
{
    private const OTP_FALLBACK = 'Your login code is {code}. It expires in {minutes} minutes. Do not share it.';

    public function requestOtp(Request $request, OtpService $otp, SiteContext $sites): JsonResponse
    {
        $phone = $this->phone($request);
        $template = DB::table('sms_templates')->where(['site_id' => $sites->id(), 'key' => 'otp', 'status' => true])->value('body_bn') ?? self::OTP_FALLBACK;

        if (! $otp->send($phone, 'matrimony-login', $template)) {
            return $this->fail('Please wait a minute before asking for another code.', 429, 'OTP_COOLDOWN');
        }

        $user = User::whereIn('phone', PhoneNumber::variants($phone))->first();

        return $this->ok(array_filter([
            'is_new' => ! $user || ! $user->sites()->where('key', 'matrimony')->exists(),
            'expires_in' => OtpService::TTL_MINUTES * 60,
            // Only set while no SMS gateway is live (OTP_FIXED_CODE, APP_ENV=local): lets the app pre-fill the code.
            'dev_code' => $otp->fixedCode(),
        ], fn ($v) => $v !== null), 'We have sent a 6-digit code by SMS.');
    }

    public function verifyOtp(Request $request, OtpService $otp, SiteContext $sites): JsonResponse
    {
        $phone = $this->phone($request);
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'min:2', 'max:100'],
            'accept_terms' => ['nullable', 'boolean'],
        ]);

        $site = $sites->current();
        $user = User::whereIn('phone', PhoneNumber::variants($phone))->first();
        $joined = $user && $user->sites()->where('sites.id', $site->id)->exists();

        // Check the form before the code: a code must not be used up by a request that fails for another reason.
        if (! $joined && empty($data['accept_terms'])) {
            return $this->fail('Please accept the terms and privacy policy to continue.', 422, 'TERMS_REQUIRED', ['accept_terms' => ['Required.']]);
        }
        if (! $user && empty($data['name'])) {
            return $this->fail('Please enter your name.', 422, 'NAME_REQUIRED', ['name' => ['Required.']]);
        }

        if (! $otp->verify($phone, 'matrimony-login', $data['code'])) {
            return $this->fail('The code is incorrect or has expired.', 422, 'OTP_INVALID', ['code' => ['The code is incorrect or has expired.']]);
        }
        if ($user && (! $user->status || $user->isBannedOn($site))) {
            return $this->fail('Your account is not active. Please contact support.', 403, 'ACCOUNT_BLOCKED');
        }
        if ($user && $user->isAdmin()) {
            return $this->fail('Staff accounts cannot use the member app.', 403);
        }

        $user = DB::transaction(function () use ($user, $phone, $data, $site, $joined, $request) {
            $user ??= User::create([
                'name' => $data['name'], 'phone' => $phone, 'password' => Hash::make(Str::random(40)),
                'type' => 2, 'status' => true, 'is_verified' => false, 'phone_verified_at' => now(),
            ]);
            if (! $joined) {
                $user->joinSite($site);
                foreach (['terms', 'privacy'] as $doc) {
                    DB::table('consents')->insertOrIgnore([
                        'user_id' => $user->id, 'site_id' => $site->id, 'document' => $doc,
                        'version' => config('matrimony.terms_version'), 'ip' => $request->ip(), 'accepted_at' => now(),
                    ]);
                }
            }

            return $user;
        });

        return $this->ok([
            'token' => $user->createToken('matrimony', ['site:matrimony'])->plainTextToken,
            'user' => ['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone],
            'has_profile' => Profile::where('user_id', $user->id)->exists(),
        ], 'Logged in.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logged out.');
    }

    private function phone(Request $request): string
    {
        $request->validate(['phone' => ['required', 'string', new BdMobile]]);

        return PhoneNumber::normalize($request->input('phone'));
    }
}
