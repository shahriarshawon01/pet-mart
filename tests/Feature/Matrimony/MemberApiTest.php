<?php

namespace Tests\Feature\Matrimony;

use App\Core\Audit\AuditLog;
use App\Core\Billing\EntitlementService;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\SubscriptionService;
use App\Core\Locations\Country;
use App\Core\Sites\Site;
use App\Models\Location;
use App\Models\User;
use App\Modules\Matrimony\Models\Block;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileContact;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Question;
use App\Modules\Matrimony\Models\Religion;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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

        $guest = $this->getJson("$this->api/profiles/{$woman->profile_code}")->assertOk()->json('data');
        $this->assertSame('A. S.', $guest['name']);
        $this->assertArrayNotHasKey('contact', $guest);
        $this->assertArrayNotHasKey('about', $guest);

        $this->getJson("$this->api/profiles/{$blocked->profile_code}", $h)->assertNotFound();
    }

    public function test_contact_needs_credit_and_owner_approval_and_is_audited(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        [$woman, $hw] = $this->member(['gender' => 'female', 'photo_visibility' => 'accepted']);
        $woman->contact->update(['phone' => '+8801999888777']);

        $detail = $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->assertOk()->json('data');
        $this->assertSame('locked', $detail['contact']['status']);
        $this->assertNull($detail['contact']['details']);

        // free plan has no contact credits
        $this->postJson("$this->api/profiles/{$woman->profile_code}/contact-request", [], $hm)->assertStatus(402)->assertJsonPath('code', 'QUOTA_EXCEEDED');

        $this->grant($man->user, 'basic');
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

    public function test_photo_visibility_and_upload_rules(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        [$woman, $hw] = $this->member(['gender' => 'female', 'photo_visibility' => 'accepted']);

        $photoId = $this->postJson("$this->api/profile/photos", ['photo' => UploadedFile::fake()->image('me.jpg', 600, 800)], $hw)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $woman->photos()->whereKey($photoId)->update(['status' => 'approved']);

        $card = $this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->json('data');
        $this->assertNull($card['photo']);
        $this->assertTrue($card['photo_locked']);
        $this->assertSame([], $card['photos']);

        $woman->update(['photo_visibility' => 'all']);
        $this->assertNotNull($this->getJson("$this->api/profiles/{$woman->profile_code}", $hm)->json('data.photo'));
    }

    public function test_manual_payment_through_api(): void
    {
        [$man, $hm] = $this->member(['gender' => 'male']);
        $this->useMatrimony();
        $method = PaymentMethod::create(['key' => 'bkash_test', 'type' => 'manual', 'display_name' => 'bKash', 'account_number' => '01XXXXXXXXX', 'is_active' => true]);
        $plan = Plan::where('code', 'basic')->first();

        $this->assertContains($method->id, collect($this->getJson("$this->api/payment-methods", $hm)->json('data'))->pluck('id')->all());

        $res = $this->postJson("$this->api/payments", [
            'plan_id' => $plan->id, 'payment_method_id' => $method->id, 'sender_number' => '01711111111',
            'transaction_id' => 'ABC123XYZ9', 'screenshot' => UploadedFile::fake()->image('r.png', 400, 800),
        ], $hm)->assertCreated();
        $this->assertStringStartsWith('MATRIMONY-', $res->json('data.invoice_no'));

        $this->assertSame('pending', $this->getJson("$this->api/orders", $hm)->json('data.0.status'));
        $this->assertSame('free', $this->getJson("$this->api/subscription", $hm)->json('data.code'));
    }
}
