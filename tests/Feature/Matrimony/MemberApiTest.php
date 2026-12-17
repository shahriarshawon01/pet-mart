<?php

namespace Tests\Feature\Matrimony;

use App\Core\Audit\AuditLog;
use App\Core\Billing\BillingException;
use App\Core\Billing\EntitlementService;
use App\Core\Billing\Feature;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\SubscriptionService;
use App\Core\Locations\Country;
use App\Core\Sites\Site;
use App\Models\Location;
use App\Models\User;
use App\Modules\Matrimony\Models\Block;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileContact;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Question;
use App\Modules\Matrimony\Models\Religion;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeSms;
use Tests\Support\MatrimonyFixtures;
use Tests\TestCase;

class MemberApiTest extends TestCase
{
    use DatabaseTransactions, MatrimonyFixtures;

    private FakeSms $sms;

    private string $api = '/api/v1/matrimony';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Cache::flush();
        $this->sms = new FakeSms;
        $this->app->instance(SmsSender::class, $this->sms);
        // required questions would block submit in these tests
        Question::query()->update(['is_required' => false]);
    }

    /** Each request authenticates from its own token (the test app would otherwise reuse the first user). */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0)
    {
        $this->app['auth']->forgetGuards();

        return parent::json($method, $uri, $data, $headers, $options);
    }

    private function tokenFor(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('matrimony', ['site:matrimony'])->plainTextToken];
    }

    private function member(array $profile = []): array
    {
        $this->useMatrimony();
        $p = $this->makeProfile($profile);
        ProfileContact::create(['profile_id' => $p->id, 'phone' => '+88017'.random_int(10000000, 99999999)]);

        return [$p, $this->tokenFor($p->user)];
    }

    /** A profile's card as it appears in search for this viewer (no profile-view credit spent). */
    private function cardOf(Profile $profile, array $headers = []): array
    {
        return collect($this->getJson("$this->api/profiles?per_page=50&sort=newest&gender={$profile->gender->value}", $headers)->assertOk()->json('data'))
            ->firstWhere('code', $profile->profile_code);
    }

    private function grant(User $user, string $planCode): void
    {
        $this->useMatrimony();
        app(SubscriptionService::class)->grant($user, Plan::where('code', $planCode)->firstOrFail(), $this->makeStaff(super: true));
    }

    public function test_otp_login_creates_account_with_consent_and_site_scoped_token(): void
    {
        $phone = '017'.random_int(10000000, 99999999);
        $this->postJson("$this->api/auth/request-otp", ['phone' => $phone])->assertOk()->assertJsonPath('data.is_new', true);
        $code = $this->sms->lastCodeFor('+88'.$phone);
        $this->assertNotNull($code);

        $this->postJson("$this->api/auth/request-otp", ['phone' => $phone])->assertStatus(429);
        $this->postJson("$this->api/auth/verify-otp", ['phone' => $phone, 'code' => $code])->assertStatus(422)->assertJsonPath('code', 'TERMS_REQUIRED');

        $token = $this->postJson("$this->api/auth/verify-otp", ['phone' => $phone, 'code' => $code, 'name' => 'Nusrat Jahan', 'accept_terms' => true])
            ->assertOk()->assertJsonPath('data.has_profile', false)->json('data.token');

        $user = User::where('phone', '+88'.$phone)->firstOrFail();
        $this->assertTrue($user->sites()->where('key', 'matrimony')->exists());
        $this->assertSame(2, \DB::table('consents')->where('user_id', $user->id)->count());
        $this->getJson("$this->api/me", ['Authorization' => "Bearer $token"])->assertOk()->assertJsonPath('data.profile', null);

        // the code cannot be used twice
        $this->postJson("$this->api/auth/verify-otp", ['phone' => $phone, 'code' => $code])->assertStatus(422);
    }

    public function test_pet_tokens_and_banned_members_are_refused(): void
    {
        $user = $this->makeUser();
        $this->getJson("$this->api/me", ['Authorization' => 'Bearer '.$user->createToken('auth_token')->plainTextToken])->assertUnauthorized();

        [$p, $headers] = $this->member();
        $p->user->sites()->updateExistingPivot(Site::byKey('matrimony')->id, ['status' => 'banned']);
        $this->getJson("$this->api/me", $headers)->assertForbidden()->assertJsonPath('code', 'ACCOUNT_BLOCKED');
    }

    public function test_profile_wizard_submit_and_review_of_later_edits(): void
    {
        $user = $this->makeUser();
        $h = $this->tokenFor($user);
        $user->joinSite(Site::byKey('matrimony'));
        $religion = Religion::value('id');

        $basic = ['display_name' => 'Karim', 'created_for' => 'self', 'gender' => 'male', 'birth_date' => now()->subYears(20)->toDateString(), 'religion_id' => $religion, 'marital_status' => 'never_married'];
        $this->postJson("$this->api/profile", $basic, $h)->assertStatus(422)->assertJsonValidationErrors('birth_date');

        $basic['birth_date'] = now()->subYears(28)->toDateString();
        $this->postJson("$this->api/profile", $basic, $h)->assertCreated()->assertJsonPath('data.status', 'draft');
        $this->postJson("$this->api/profile/submit", [], $h)->assertStatus(422)->assertJsonValidationErrors('missing');

        $country = Country::where('iso2', 'BD')->value('id');
        $this->putJson("$this->api/profile/addresses", ['present' => ['country_id' => $country, 'location_id' => Location::value('id'), 'address_line' => 'House 1']], $h)->assertOk();
        $this->putJson("$this->api/profile/contact", ['phone' => '+8801711000000', 'show_guardian_instead' => false], $h)->assertOk();
        $this->putJson("$this->api/profile/educations", ['items' => [['education_level_id' => EducationLevel::value('id'), 'institution' => 'DU']]], $h)->assertOk();
        $this->putJson("$this->api/profile/answers", ['answers' => ['smoking' => 'Maybe']], $h)->assertStatus(422);
        $this->putJson("$this->api/profile/answers", ['answers' => ['smoking' => 'No']], $h)->assertOk()->assertJsonPath('data.answers.smoking', 'No');

        $this->postJson("$this->api/profile/submit", [], $h)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->putJson("$this->api/profile/basic", $basic, $h)->assertStatus(423);

        // after approval, a public edit goes to review and the live profile stays as it was
        $profile = Profile::where('user_id', $user->id)->first();
        $profile->update(['status' => 'active', 'approved_at' => now()]);
        $edited = array_diff_key($basic, ['gender' => 1]) + ['about' => 'New about text'];
        $this->putJson("$this->api/profile/basic", $edited, $h)->assertOk()->assertJsonPath('data.pending_revision.sections', ['basic']);
        $this->assertNull($profile->fresh()->about);
        $this->assertSame('New about text', ProfileRevision::where('profile_id', $profile->id)->first()->changes['basic']['about']);

        // private sections apply at once
        $this->putJson("$this->api/profile/preference", ['age_min' => 20, 'age_max' => 30, 'religion_ids' => [$religion], 'marital_statuses' => ['never_married']], $h)
            ->assertOk()->assertJsonPath('data.preference.age_max', 30);
    }

    public function test_member_can_correct_gender_and_birth_date(): void
    {
        [$profile, $h] = $this->member(['gender' => 'female', 'status' => 'draft']);
        $basic = ['display_name' => 'Rahim', 'created_for' => 'self', 'gender' => 'male', 'birth_date' => now()->subYears(30)->toDateString(), 'religion_id' => $profile->religion_id, 'marital_status' => 'never_married'];

        // a man must be 21 or older, checked against the new gender
        $this->putJson("$this->api/profile/basic", ['birth_date' => now()->subYears(19)->toDateString()] + $basic, $h)->assertStatus(422)->assertJsonValidationErrors('birth_date');

        // a draft is not public yet, so the change applies at once
        $this->putJson("$this->api/profile/basic", $basic, $h)->assertOk()->assertJsonPath('data.basic.gender', 'male');

        // on a live biodata the change waits for review
        $profile->update(['status' => 'active', 'approved_at' => now()]);
        $this->putJson("$this->api/profile/basic", ['gender' => 'female'] + $basic, $h)->assertOk()->assertJsonPath('data.pending_revision.sections', ['basic']);
        $this->assertSame('male', $profile->fresh()->gender->value);
        $this->assertSame('female', ProfileRevision::where('profile_id', $profile->id)->first()->changes['basic']['gender']);
    }

    public function test_search_respects_gender_blocks_and_guest_limits(): void
    {
        [$viewer, $h] = $this->member(['gender' => 'male', 'display_name' => 'Viewer Man']);
        [$woman] = $this->member(['gender' => 'female', 'display_name' => 'Ayesha Siddiqua']);
        [$blocked] = $this->member(['gender' => 'female']);
        [$man] = $this->member(['gender' => 'male']);
        Block::create(['profile_id' => $blocked->id, 'target_profile_id' => $viewer->id]);

        $codes = collect($this->getJson("$this->api/profiles?per_page=50&sort=newest", $h)->assertOk()->json('data'))->pluck('code');
        $this->assertTrue($codes->contains($woman->profile_code));
        $this->assertFalse($codes->contains($blocked->profile_code));
        $this->assertFalse($codes->contains($man->profile_code));
        $this->assertFalse($codes->contains($viewer->profile_code));

        // guests see cards with initials only, and cannot open a profile
        $guestCard = collect($this->getJson("$this->api/profiles?per_page=50&sort=newest&gender=female")->json('data'))->firstWhere('code', $woman->profile_code);
        $this->assertSame('A. S.', $guestCard['name']);
        $this->getJson("$this->api/profiles/{$woman->profile_code}")->assertStatus(401)->assertJsonPath('code', 'LOGIN_REQUIRED');

        $this->getJson("$this->api/profiles/{$blocked->profile_code}", $h)->assertNotFound();
    }

    public function test_contact_needs_credit_and_owner_approval_and_is_audited(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        [$woman, $hw] = $this->member(['gender' => 'female', 'photo_visibility' => 'accepted']);
        $woman->contact->update(['phone' => '+8801999888777']);

        // free plan has no contact credits
        $this->postJson("$this->api/profiles/{$woman->profile_code}/contact-request", [], $hm)->assertStatus(402)->assertJsonPath('code', 'QUOTA_EXCEEDED');

        $this->grant($man->user, 'basic');
        $detail = $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->assertOk()->json('data');
        $this->assertSame('locked', $detail['contact']['status']);
        $this->assertNull($detail['contact']['details']);
        $id = $this->postJson("$this->api/profiles/{$woman->profile_code}/contact-request", [], $hm)->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->assertSame('pending', $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->json('data.contact.status'));

        // only the owner can decide, and only her own requests
        $this->postJson("$this->api/contact-requests/$id/approve", [], $hm)->assertNotFound();
        $this->postJson("$this->api/contact-requests/$id/approve", [], $hw)->assertOk()->assertJsonPath('data.status', 'approved');

        $after = $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->assertOk()->json('data');
        $this->assertSame('+8801999888777', $after['contact']['details']['phone']);
        $this->assertTrue($after['connected']);
        $this->assertTrue(AuditLog::where('action', 'matrimony.contact.revealed')->where('subject_id', $woman->id)->exists());

        // a second request to the same person costs nothing extra
        $this->assertSame(1, app(EntitlementService::class)->summary($man->user)['contact_request']['used']);
    }

    public function test_interest_accept_then_chat_with_plan(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        [$woman, $hw] = $this->member(['gender' => 'female']);

        $this->postJson("$this->api/profiles/{$woman->profile_code}/messages", ['body' => 'Hi'], $hm)->assertStatus(422);

        $id = $this->postJson("$this->api/profiles/{$woman->profile_code}/interest", ['message' => 'Salam'], $hm)->assertCreated()->json('data.id');
        $this->postJson("$this->api/profiles/{$woman->profile_code}/interest", [], $hm)->assertStatus(422);
        $this->assertSame([$id], collect($this->getJson("$this->api/interests?box=received", $hw)->json('data'))->pluck('id')->all());
        $this->postJson("$this->api/interests/$id/accept", [], $hw)->assertOk()->assertJsonPath('data.status', 'accepted');

        // connected, but the free plan has no chat
        $this->postJson("$this->api/profiles/{$woman->profile_code}/messages", ['body' => 'Hi'], $hm)->assertStatus(402);

        $this->grant($man->user, 'basic');
        $conversationId = $this->postJson("$this->api/profiles/{$woman->profile_code}/messages", ['body' => 'Assalamu alaikum'], $hm)->assertCreated()->json('data.conversation_id');

        $list = $this->getJson("$this->api/conversations", $hw)->assertOk()->json('data');
        $this->assertSame(1, $list[0]['unread']);
        $messages = $this->getJson("$this->api/conversations/$conversationId/messages", $hw)->assertOk()->json('data');
        $this->assertSame('Assalamu alaikum', $messages[0]['body']);
        $this->assertSame(0, $this->getJson("$this->api/conversations", $hw)->json('data.0.unread'));

        [$stranger, $hs] = $this->member(['gender' => 'female']);
        $this->getJson("$this->api/conversations/$conversationId/messages", $hs)->assertNotFound();
    }

    public function test_login_limits_are_per_phone_not_per_shared_ip(): void
    {
        // Six different people on one mobile-network IP can all ask for a code in the same minute.
        foreach (range(1, 6) as $i) {
            $this->postJson("$this->api/auth/request-otp", ['phone' => '0179900000'.$i])->assertOk();
        }

        // One number is limited: five tries a minute, then a clear message.
        foreach (range(1, 5) as $i) {
            $this->postJson("$this->api/auth/verify-otp", ['phone' => '01799000009', 'code' => '000000', 'accept_terms' => true, 'name' => 'Test'])->assertStatus(422);
        }
        $this->postJson("$this->api/auth/verify-otp", ['phone' => '01799000009', 'code' => '000000'])
            ->assertStatus(429)->assertJsonPath('message', 'Too many tries. Please wait a minute and try again.');
    }

    public function test_phone_numbers_must_have_eleven_digits(): void
    {
        $this->postJson("$this->api/auth/request-otp", ['phone' => '0171234567'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson("$this->api/auth/request-otp", ['phone' => '017123456789'])->assertStatus(422)->assertJsonValidationErrors('phone');

        [$me, $h] = $this->member();
        $this->putJson("$this->api/profile/contact", ['phone' => '1712345678'], $h)->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->putJson("$this->api/profile/contact", ['phone' => '01712345678', 'guardian_phone' => '0171'], $h)->assertStatus(422)->assertJsonValidationErrors('guardian_phone');
        $this->putJson("$this->api/profile/contact", ['phone' => '+88 017-1234-5678'], $h)->assertOk();
        $this->assertSame('01712345678', $me->refresh()->contact->phone, 'stored as 01XXXXXXXXX whatever the spacing');
    }

    public function test_photo_visibility_and_upload_rules(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        [$woman, $hw] = $this->member(['gender' => 'female', 'photo_visibility' => 'accepted']);

        $photoId = $this->postJson("$this->api/profile/photos", ['photo' => UploadedFile::fake()->image('me.jpg', 600, 800)], $hw)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $woman->photos()->whereKey($photoId)->update(['status' => 'approved']);

        $card = $this->cardOf($woman, $hm);
        $this->assertNull($card['photo']);
        $this->assertTrue($card['photo_locked']);
        $this->assertSame('private', $card['photo_lock'], 'the UI explains that the owner keeps photos for accepted interests');

        // 'all' / 'members': still blurred for a free member, who gets only the 16 px preview
        $woman->update(['photo_visibility' => 'all']);
        $card = $this->cardOf($woman, $hm);
        $this->assertNull($card['photo']);
        $this->assertTrue($card['photo_locked']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $card['photo_preview']);
        $this->assertSame('plan', $card['photo_lock']);
        $this->assertNull($this->cardOf($woman)['photo'], 'guests never see photos');
        $this->assertSame('login', $this->cardOf($woman)['photo_lock']);

        // a paid plan (view_photos) opens them
        $this->grant($man->user, 'basic');
        $card = $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->assertOk()->json('data');
        $this->assertNotNull($card['photo']);
        $this->assertNotEmpty($card['photos']);
        $this->assertFalse($card['photo_locked']);
        $this->assertNull($card['photo_preview']);
        $this->assertNull($card['photo_lock']);

        // 'accepted' stays locked even on a paid plan, until the two are connected
        $woman->update(['photo_visibility' => 'accepted']);
        $this->assertNull($this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->json('data.photo'));
    }

    public function test_opening_profiles_needs_a_plan_and_spends_one_view_per_profile(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $women = collect(range(1, 3))->map(fn () => $this->member(['gender' => 'female'])[0]);

        // no plan: 402 with the feature, so the app can open the plans page
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertStatus(402)
            ->assertJsonPath('code', 'QUOTA_EXCEEDED')->assertJsonPath('feature', 'profile_view');

        // a plan with 2 views: two different profiles open, the same one again is free, a third is refused
        $this->grant($man->user, 'basic');
        $sub = app(SubscriptionService::class)->current($man->user);
        $sub->quotas()->whereHas('feature', fn ($q) => $q->where('key', 'profile_view'))->update(['quota' => 2]);

        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertOk();
        $this->getJson("$this->api/profiles/{$women[1]->profile_code}", $hm)->assertOk();
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertOk();
        $this->getJson("$this->api/profiles/{$women[2]->profile_code}", $hm)->assertStatus(402);
        $this->assertSame(2, app(EntitlementService::class)->summary($man->user)['profile_view']['used']);

        // someone who sent you an interest can always be opened, at no cost
        $sender = $women[2];
        Interest::create(['sender_profile_id' => $sender->id, 'receiver_profile_id' => $man->id, 'status' => 'pending']);
        $this->getJson("$this->api/profiles/{$sender->profile_code}", $hm)->assertOk();

        // own profile always opens; a member without biodata is asked to make one
        $this->getJson("$this->api/profiles/{$man->profile_code}", $hm)->assertOk();
        $noBio = $this->makeUser();
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $this->tokenFor($noBio))->assertStatus(403)->assertJsonPath('code', 'PROFILE_REQUIRED');
    }

    private function setViews(User $user, int $quota): void
    {
        app(SubscriptionService::class)->current($user)->quotas()
            ->whereHas('feature', fn ($q) => $q->where('key', 'profile_view'))->update(['quota' => $quota]);
    }

    private function viewPack(int $views = 10): Plan
    {
        $this->useMatrimony();
        $pack = Plan::create(['code' => 'test_pack_'.random_int(1000, 9999), 'kind' => Plan::KIND_PACK, 'name' => 'Extra views', 'price' => 199,
            'currency' => 'BDT', 'duration_days' => null, 'is_active' => true, 'is_public' => true]);
        $pack->planFeatures()->create(['feature_id' => Feature::where('key', 'profile_view')->value('id'), 'quota' => $views, 'enabled' => true]);

        return $pack;
    }

    public function test_used_up_views_say_so_and_opened_profiles_stay_open_across_renewal_until_the_plan_ends(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $women = collect(range(1, 3))->map(fn () => $this->member(['gender' => 'female'])[0]);

        // no plan at all: reason no_plan
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertStatus(402)->assertJsonPath('reason', 'no_plan');

        $this->grant($man->user, 'basic');
        $this->setViews($man->user, 2);
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertOk()
            ->assertJsonPath('data.view_credit.spent', true)->assertJsonPath('data.view_credit.remaining', 1);
        $this->getJson("$this->api/profiles/{$women[1]->profile_code}", $hm)->assertOk()->assertJsonPath('data.view_credit.remaining', 0);
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertOk()->assertJsonPath('data.view_credit.spent', false);
        // plan has the feature but every view is spent: reason used_up
        $this->getJson("$this->api/profiles/{$women[2]->profile_code}", $hm)->assertStatus(402)->assertJsonPath('reason', 'used_up');

        // renewing: profiles opened in the earlier subscription open again for free
        $this->grant($man->user, 'basic');
        $this->getJson("$this->api/profiles/{$women[1]->profile_code}", $hm)->assertOk()->assertJsonPath('data.view_credit.spent', false);
        $this->assertSame(0, app(EntitlementService::class)->summary($man->user)['profile_view']['used']);

        $opened = $this->getJson("$this->api/opened-profiles", $hm)->assertOk()->assertJsonPath('meta.access_active', true);
        $this->assertEqualsCanonicalizing([$women[0]->profile_code, $women[1]->profile_code], collect($opened->json('data'))->pluck('code')->all());

        // the plan ends: everything locks again, the list stays but says access is off
        app(SubscriptionService::class)->current($man->user)->update(['ends_at' => now()->subMinute()]);
        app(SubscriptionService::class)->expireDue();
        $this->getJson("$this->api/profiles/{$women[0]->profile_code}", $hm)->assertStatus(402)->assertJsonPath('reason', 'no_plan');
        $this->getJson("$this->api/opened-profiles", $hm)->assertOk()->assertJsonPath('meta.access_active', false)->assertJsonCount(2, 'data');
    }

    public function test_buying_again_while_a_plan_runs_adds_days_and_unused_views(): void
    {
        [$man] = $this->member(['gender' => 'male']);
        $subs = app(SubscriptionService::class);
        $this->grant($man->user, 'basic');
        $first = $subs->current($man->user);
        $basic = Plan::where('code', 'basic')->first();
        $basicViews = $basic->planFeatures()->whereHas('feature', fn ($q) => $q->where('key', 'profile_view'))->value('quota');
        $first->quotas()->whereHas('feature', fn ($q) => $q->where('key', 'profile_view'))->update(['used' => 1]);
        $firstEnds = $first->ends_at;

        $this->grant($man->user, 'basic');
        $second = $subs->current($man->user);
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame('expired', $first->fresh()->status);
        // days left on the first plan are kept: the new end is the old end plus the plan length
        $this->assertTrue($second->ends_at->diffInMinutes($firstEnds->copy()->addDays($basic->duration_days), true) < 2);
        // unused views carry over: (basic - 1) + basic
        $this->assertSame($basicViews * 2 - 1, app(EntitlementService::class)->summary($man->user)['profile_view']['remaining']);
        $this->assertSame($first->id, $second->plan_snapshot['carried_over_from']);
    }

    public function test_view_pack_adds_views_to_a_running_plan_only(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $pack = $this->viewPack(10);
        $subs = app(SubscriptionService::class);
        $admin = $this->makeStaff(super: true);

        // no paid plan: the pack is refused, both when granted and when paid for
        $this->assertThrows(fn () => $subs->grant($man->user, $pack, $admin), BillingException::class);
        $method = PaymentMethod::where('is_active', true)->get()->first(fn ($m) => $m->isManual());
        if ($method) {
            $this->postJson("$this->api/payments", ['plan_id' => $pack->id, 'payment_method_id' => $method->id,
                'sender_number' => '01711111111', 'transaction_id' => 'PACK'.random_int(100000, 999999)], $hm)->assertStatus(422);
        }

        $this->grant($man->user, 'basic');
        $this->setViews($man->user, 2);
        $before = $subs->current($man->user);
        $subs->grant($man->user, $pack, $admin);
        $after = $subs->current($man->user);

        // same subscription, same end date, 10 more views
        $this->assertSame($before->id, $after->id);
        $this->assertEquals($before->ends_at, $after->ends_at);
        $this->assertSame(12, app(EntitlementService::class)->summary($man->user)['profile_view']['remaining']);
        $this->assertSame($pack->code, $after->fresh()->plan_snapshot['packs'][0]['code']);
    }

    public function test_register_and_log_in_with_phone_and_password(): void
    {
        $phone = '017'.random_int(10000000, 99999999);
        $form = ['name' => 'Nusrat Jahan', 'phone' => $phone, 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        $this->postJson("$this->api/auth/register", $form)->assertStatus(422)->assertJsonValidationErrors('accept_terms');
        $this->postJson("$this->api/auth/register", ['password_confirmation' => 'other'] + $form + ['accept_terms' => true])->assertStatus(422)->assertJsonValidationErrors('password');

        $token = $this->postJson("$this->api/auth/register", $form + ['accept_terms' => true])->assertOk()
            ->assertJsonPath('data.has_profile', false)->json('data.token');
        $user = User::where('phone', '+88'.$phone)->firstOrFail();
        $this->assertNull($user->phone_verified_at);   // not proven until SMS codes are live
        $this->assertTrue($user->sites()->where('key', 'matrimony')->exists());
        $this->assertSame(2, \Illuminate\Support\Facades\DB::table('consents')->where('user_id', $user->id)->count());
        $this->getJson("$this->api/me", ['Authorization' => "Bearer $token"])->assertOk();

        // the same number cannot register twice (also in +880 form)
        $this->postJson("$this->api/auth/register", ['phone' => '+88'.$phone] + $form + ['accept_terms' => true])->assertStatus(422)->assertJsonPath('code', 'PHONE_TAKEN');

        $this->postJson("$this->api/auth/login", ['phone' => $phone, 'password' => 'wrong-pass'])->assertStatus(422)->assertJsonPath('code', 'LOGIN_FAILED');
        $this->postJson("$this->api/auth/login", ['phone' => $phone, 'password' => 'secret-pass-1'])->assertOk()->assertJsonStructure(['data' => ['token']]);

        // a blocked account cannot log in
        $user->update(['status' => false]);
        $this->postJson("$this->api/auth/login", ['phone' => $phone, 'password' => 'secret-pass-1'])->assertStatus(403);
    }

    public function test_pet_hub_account_joins_with_its_password_after_accepting_terms_and_staff_are_refused(): void
    {
        $pet = $this->makeUser(['password' => Hash::make('pethub-pass')]);
        $phone = '0'.substr($pet->phone, 4);

        $this->postJson("$this->api/auth/login", ['phone' => $phone, 'password' => 'pethub-pass'])->assertStatus(422)->assertJsonPath('code', 'TERMS_REQUIRED');
        $this->assertFalse($pet->sites()->where('key', 'matrimony')->exists());
        $this->postJson("$this->api/auth/login", ['phone' => $phone, 'password' => 'pethub-pass', 'accept_terms' => true])->assertOk();
        $this->assertTrue($pet->sites()->where('key', 'matrimony')->exists());

        $staff = $this->makeStaff(super: true);
        $staff->forceFill(['password' => Hash::make('staff-pass')])->save();
        $this->postJson("$this->api/auth/login", ['phone' => '0'.substr($staff->phone, 4), 'password' => 'staff-pass', 'accept_terms' => true])->assertStatus(403);
    }

    public function test_sms_code_login_is_off_unless_enabled(): void
    {
        config(['matrimony.otp_login' => false]);
        $this->getJson("$this->api/auth/options")->assertOk()->assertJsonPath('data.otp', false)->assertJsonPath('data.password', true);
        $this->postJson("$this->api/auth/request-otp", ['phone' => '017'.random_int(10000000, 99999999)])->assertStatus(404)->assertJsonPath('code', 'OTP_DISABLED');
        $this->postJson("$this->api/auth/verify-otp", ['phone' => '017'.random_int(10000000, 99999999), 'code' => '123456'])->assertStatus(404);
        $this->assertSame([], $this->sms->sent);
    }

    public function test_payment_without_screenshot_and_dev_otp_code(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $this->useMatrimony();
        $method = PaymentMethod::create(['key' => 'nagad_test', 'type' => 'manual', 'display_name' => 'Nagad', 'account_number' => '01XXXXXXXXX', 'is_active' => true]);
        $this->postJson("$this->api/payments", [
            'plan_id' => Plan::where('code', 'basic')->first()->id, 'payment_method_id' => $method->id,
            'sender_number' => '01711111112', 'transaction_id' => 'NOSHOT1234',
        ], $hm)->assertCreated();

        // the fixed code is only ever sent back outside production-like environments (APP_ENV=local)
        $this->assertArrayNotHasKey('dev_code', $this->postJson("$this->api/auth/request-otp", ['phone' => '01799999998'])->assertOk()->json('data'));
    }

    public function test_manual_payment_through_api(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $this->useMatrimony();
        $method = PaymentMethod::create(['key' => 'bkash_test', 'type' => 'manual', 'display_name' => 'bKash', 'account_number' => '01XXXXXXXXX', 'is_active' => true]);
        $plan = Plan::where('code', 'basic')->first();

        $listed = collect($this->getJson("$this->api/payment-methods", $hm)->json('data'))->keyBy('id');
        $this->assertTrue($listed[$method->id]['available']);
        $this->assertSame('01XXXXXXXXX', $listed[$method->id]['account_number']);

        // an off method is still listed (members always see the options) but without its number, and cannot be used
        $off = PaymentMethod::create(['key' => 'rocket_test', 'type' => 'manual', 'display_name' => 'Rocket', 'account_number' => '016419590861', 'is_active' => false]);
        $row = collect($this->getJson("$this->api/payment-methods", $hm)->json('data'))->firstWhere('id', $off->id);
        $this->assertFalse($row['available']);
        $this->assertNull($row['account_number']);
        $this->postJson("$this->api/payments", ['plan_id' => Plan::where('code', 'basic')->first()->id, 'payment_method_id' => $off->id,
            'sender_number' => '01711111113', 'transaction_id' => 'OFFMETHOD1'], $hm)->assertStatus(422);

        $res = $this->postJson("$this->api/payments", [
            'plan_id' => $plan->id, 'payment_method_id' => $method->id, 'sender_number' => '01711111111',
            'transaction_id' => 'ABC123XYZ9', 'screenshot' => UploadedFile::fake()->image('r.png', 400, 800),
        ], $hm)->assertCreated();
        $this->assertStringStartsWith('MATRIMONY-', $res->json('data.invoice_no'));

        $this->assertSame('pending', $this->getJson("$this->api/orders", $hm)->json('data.0.status'));
        $this->assertSame('free', $this->getJson("$this->api/subscription", $hm)->json('data.code'));
    }
}
