<?php

namespace Tests\Feature\Matrimony;

use App\Core\Admin\SiteAccess;
use App\Core\Audit\AuditLog;
use App\Core\Billing\Feature;
use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\Subscription;
use App\Core\Locations\Country;
use App\Core\Media\MediaService;
use App\Core\Sites\Site;
use App\Models\User;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileContact;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\Report;
use App\Modules\Matrimony\Models\ReportReason;
use App\Modules\Matrimony\Models\Verification;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeSms;
use Tests\Support\MatrimonyFixtures;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use DatabaseTransactions, MatrimonyFixtures;

    private string $api = '/api/v1/admin/matrimony';

    private FakeSms $sms;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Cache::flush();
        $this->sms = new FakeSms;
        $this->app->instance(SmsSender::class, $this->sms);
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->useMatrimony();
    }

    private function actAs(User $staff): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs($staff, 'web');
    }

    private function completeProfile(array $attrs = []): Profile
    {
        $p = $this->makeProfile($attrs);
        ProfileContact::create(['profile_id' => $p->id, 'phone' => '+8801711000000']);
        $p->addresses()->create(['type' => 'present', 'country_id' => Country::where('iso2', 'BD')->value('id')]);

        return $p;
    }

    public function test_routes_need_their_own_permission(): void
    {
        $this->actAs($this->makeStaff(['matrimony_photo_view', 'matrimony_photo_approve']));

        $this->getJson("$this->api/photos")->assertOk()->assertJsonPath('status', 2000);
        $this->getJson("$this->api/payments")->assertForbidden();
        $this->getJson("$this->api/profiles")->assertForbidden();
        $this->getJson("$this->api/verifications")->assertForbidden();
    }

    public function test_staff_cannot_reach_another_website_by_changing_the_header(): void
    {
        // Pet Hub staff who also hold Matrimonial permissions, but not the Matrimonial menu.
        $pet = $this->makeStaff(['general_setting_update', 'contact_message_view', 'matrimony_payment_view', 'admin_user_view'], sites: ['pet']);
        $this->actAs($pet);
        $save = fn (string $site) => $this->withHeader('X-Site', $site)->postJson('/api/general_setting', ['settings' => ['no_such_key' => 'x']]);

        $save('pet')->assertOk()->assertJsonPath('status', 2000);
        $save('matrimony')->assertForbidden();
        $this->withHeader('X-Site', 'matrimony')->getJson('/api/v1/admin/contact-messages')->assertForbidden();
        $this->getJson("$this->api/payments")->assertForbidden(); // fixed to Matrimonial: the header does not matter
        $this->withHeader('X-Site', 'matrimony')->getJson('/api/v1/admin/users')->assertOk(); // admin users are global

        // Matrimonial staff cannot moderate Pet Hub listings, whatever website the header names.
        $mat = $this->makeStaff(['moderation_view', 'matrimony_payment_view']);
        $this->actAs($mat);
        $this->withHeader('X-Site', 'matrimony')->getJson('/api/v1/admin/moderation')->assertForbidden();
        $this->withHeader('X-Site', 'pet')->getJson('/api/v1/admin/moderation')->assertForbidden();
        $this->getJson("$this->api/payments")->assertOk();

        // Sidebar badges carry only counts the admin may see.
        $badges = $this->withHeader('X-Site', 'matrimony')->getJson('/api/v1/admin/notifications/summary')->assertOk()->json('result.badges');
        foreach (array_keys($badges) as $menu) {
            $this->assertSame('matrimony_payment', $menu);
        }
        $this->assertTrue(SiteAccess::allows($mat, 'matrimony_payment_view', 'pet'), 'matrimony permissions act on Matrimonial whatever the header');
        $this->assertFalse(SiteAccess::allows($mat, 'moderation_view', 'matrimony'), 'Pet Hub alerts never reach Matrimonial-only staff');
    }

    public function test_profile_approval_flow_with_sms_and_audit(): void
    {
        $this->actAs($this->makeStaff(super: true));
        $incomplete = $this->makeProfile(['status' => 'pending']);
        $this->postJson("$this->api/profiles/{$incomplete->id}/approve")->assertStatus(422);

        $p = $this->completeProfile(['status' => 'pending', 'submitted_at' => now()]);
        $this->assertContains($p->id, collect($this->getJson("$this->api/profiles?status=pending&perPage=100")->assertOk()->json('result.data'))->pluck('id')->all());
        $this->postJson("$this->api/profiles/{$p->id}/approve")->assertOk();

        $this->assertSame('active', $p->fresh()->status->value);
        $this->assertTrue(DB::table('sms_logs')->where('user_id', $p->user_id)->where('template', 'profile_approved')->exists());
        $this->assertTrue(AuditLog::where('action', 'matrimony.profile.approved')->where('subject_id', $p->id)->exists());

        $this->postJson("$this->api/profiles/{$p->id}/suspend", ['suspend' => true, 'reason' => 'Fake photos'])->assertOk();
        $this->assertSame('suspended', $p->fresh()->status->value);
    }

    public function test_revision_approval_applies_changes(): void
    {
        $this->actAs($this->makeStaff(super: true));
        $p = $this->completeProfile();
        $basic = ['display_name' => 'Updated Name', 'created_for' => 'self', 'birth_date' => $p->birth_date->toDateString(), 'religion_id' => $p->religion_id, 'marital_status' => 'never_married', 'about' => 'Edited'];
        $revision = ProfileRevision::create(['profile_id' => $p->id, 'changes' => ['basic' => $basic], 'status' => 'pending']);

        $this->postJson("$this->api/revisions/{$revision->id}/approve")->assertOk();
        $this->assertSame('Updated Name', $p->fresh()->display_name);
        $this->assertSame('approved', $revision->fresh()->status);
    }

    public function test_staff_can_create_and_edit_a_profile_for_an_offline_client(): void
    {
        $this->actAs($this->makeStaff(['matrimony_profile_add', 'matrimony_profile_update']));
        $phone = '018'.random_int(10000000, 99999999);

        $id = $this->postJson("$this->api/profiles", [
            'phone' => $phone, 'account_name' => 'Guardian', 'display_name' => 'Client Bride', 'created_for' => 'daughter', 'gender' => 'female',
            'birth_date' => now()->subYears(24)->toDateString(), 'religion_id' => Religion::value('id'), 'marital_status' => 'never_married',
        ])->assertCreated()->json('result.id');

        $profile = Profile::findOrFail($id);
        $this->assertSame('admin', $profile->created_via);
        $this->putJson("$this->api/profiles/$id/answers", ['answers' => ['smoking' => 'Sometimes']])->assertStatus(422);
        $this->putJson("$this->api/profiles/$id/contact", ['phone' => '+8801811000000'])->assertOk();
        $this->assertTrue(AuditLog::where('action', 'matrimony.profile.edited_by_staff')->where('subject_id', $id)->exists());
    }

    public function test_staff_correct_gender_with_a_reason(): void
    {
        $this->actAs($this->makeStaff(['matrimony_profile_view', 'matrimony_profile_update']));
        $p = $this->completeProfile(['gender' => 'female']);
        $man = $this->completeProfile(['gender' => 'male']);
        $interest = Interest::create(['sender_profile_id' => $man->id, 'receiver_profile_id' => $p->id, 'status' => 'pending']);
        $request = ContactRequest::create(['requester_profile_id' => $p->id, 'target_profile_id' => $man->id, 'status' => 'pending']);
        $basic = ['display_name' => $p->display_name, 'created_for' => 'self', 'gender' => 'male', 'birth_date' => $p->birth_date->toDateString(), 'religion_id' => $p->religion_id, 'marital_status' => 'never_married'];

        $this->putJson("$this->api/profiles/{$p->id}/basic", $basic)->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->assertSame('female', $p->fresh()->gender->value);

        $this->putJson("$this->api/profiles/{$p->id}/basic", $basic + ['reason' => 'Chose the wrong gender at sign-up'])->assertOk()->assertJsonPath('result.basic.gender', 'male');
        $this->assertSame('male', $p->fresh()->gender->value);
        $this->assertSame('withdrawn', $interest->fresh()->status);
        $this->assertSame('cancelled', $request->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'matrimony.profile.gender_changed')->where('subject_id', $p->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'matrimony.profile.edited_by_staff')->where('subject_id', $p->id)->where('meta->reason', 'Chose the wrong gender at sign-up')->exists());
        $this->assertTrue(DB::table('sms_logs')->where('user_id', $p->user_id)->where('template', 'profile_corrected')->exists());

        // an ordinary edit needs no reason
        $this->putJson("$this->api/profiles/{$p->id}/basic", ['about' => 'Edited by staff'] + $basic)->assertOk();
    }

    public function test_payment_queue_warns_and_approval_activates_plan(): void
    {
        $method = PaymentMethod::create(['key' => 'bkash_a', 'type' => 'manual', 'display_name' => 'bKash', 'account_number' => '01XXXXXXXXX', 'is_active' => true]);
        $plan = Plan::where('code', 'standard')->first();
        $file = UploadedFile::fake()->image('r.png', 400, 800);
        $copy = new UploadedFile($file->getRealPath(), 'r2.png', 'image/png', null, true);
        $svc = app(ManualPaymentService::class);
        $first = $svc->submit($this->makeUser(), $plan, $method, '01711111111', 'TRXA'.Str::random(6), $file);
        $second = $svc->submit($this->makeUser(), $plan, $method, '01722222222', 'TRXB'.Str::random(6), $copy);

        $this->actAs($this->makeStaff(['matrimony_payment_view', 'matrimony_payment_approve']));
        $rows = collect($this->getJson("$this->api/payments?perPage=100")->assertOk()->json('result.data'))->keyBy('id');
        $this->assertSame('DUPLICATE_SCREENSHOT', $rows[$second->id]['warnings'][0]['code']);
        $this->assertStringContainsString('/api/v1/core/media/', $rows[$second->id]['proof_url']);

        $this->postJson("$this->api/payments/{$first->id}/approve")->assertOk();
        $this->assertTrue(Subscription::where('user_id', $first->order->user_id)->current()->where('plan_id', $plan->id)->exists());
        $this->postJson("$this->api/payments/{$first->id}/approve")->assertStatus(422);
        $this->postJson("$this->api/payments/{$second->id}/reject", ['reason' => 'Screenshot reused'])->assertForbidden();
    }

    public function test_verification_review_uses_signed_links_and_sets_badge(): void
    {
        $p = $this->completeProfile();
        $media = app(MediaService::class);
        $v = Verification::create([
            'profile_id' => $p->id, 'nid_number' => '1234567890', 'status' => 'pending',
            'nid_front_media_id' => $media->storeImage(UploadedFile::fake()->image('f.jpg', 600, 400), 'nid', 'private', $p)->id,
            'selfie_media_id' => $media->storeImage(UploadedFile::fake()->image('s.jpg', 600, 600), 'nid', 'private', $p)->id,
        ]);
        $staff = $this->makeStaff(['matrimony_verification_view', 'matrimony_verification_approve']);
        $this->actAs($staff);

        $case = $this->getJson("$this->api/verifications/{$v->id}")->assertOk()->json('result');
        $this->assertSame('1234567890', $case['nid_number']);
        $this->get($case['nid_front'])->assertOk();
        $this->assertSame(2, AuditLog::where('action', 'media.private_link')->where('actor_id', $staff->id)->count());

        $this->postJson("$this->api/verifications/{$v->id}/approve")->assertOk();
        $this->assertNotNull($p->fresh()->verified_at);

        // rejecting needs a note, which the member sees
        $other = Verification::create(['profile_id' => $this->completeProfile()->id, 'nid_number' => '9876543210', 'status' => 'pending']);
        $this->actAs($this->makeStaff(['matrimony_verification_view', 'matrimony_verification_reject']));
        $this->postJson("$this->api/verifications/{$other->id}/reject")->assertStatus(422)->assertJsonValidationErrors('note');
        $this->postJson("$this->api/verifications/{$other->id}/reject", ['note' => 'NID photo is blurred'])->assertOk();
        $this->assertSame('rejected', $other->fresh()->status);
        $this->assertSame('NID photo is blurred', $other->fresh()->note);
    }

    public function test_reports_and_admin_contact_decisions(): void
    {
        $this->actAs($this->makeStaff(super: true));
        [$a, $b] = [$this->completeProfile(['gender' => 'male']), $this->completeProfile()];
        $report = Report::create(['reporter_profile_id' => $a->id, 'target_profile_id' => $b->id, 'reason_id' => ReportReason::value('id'), 'status' => 'pending']);

        $this->postJson("$this->api/reports/{$report->id}/resolve", ['action' => 'suspend', 'note' => 'Confirmed fake'])->assertOk();
        $this->assertSame('suspended', $b->fresh()->status->value);
        $this->assertSame('actioned', $report->fresh()->status);

        $request = ContactRequest::create(['requester_profile_id' => $b->id, 'target_profile_id' => $a->id, 'status' => 'pending']);
        $this->postJson("$this->api/contact-requests/{$request->id}/approve", ['note' => 'Family agreed by phone'])->assertOk();
        $this->assertSame('admin', $request->fresh()->decided_by_type);
    }

    public function test_staff_can_reset_a_member_password_once_and_it_is_audited(): void
    {
        $p = $this->completeProfile();
        $p->user->createToken('matrimony', ['site:matrimony']);
        $this->actAs($this->makeStaff(['matrimony_profile_view']));
        $this->postJson("$this->api/profiles/{$p->id}/reset-password", ['reason' => 'Member called'])->assertForbidden();

        $this->actAs($this->makeStaff(['matrimony_profile_suspend']));
        $this->postJson("$this->api/profiles/{$p->id}/reset-password", [])->assertStatus(422);
        $password = $this->postJson("$this->api/profiles/{$p->id}/reset-password", ['reason' => 'Member called from own number'])->assertOk()->json('result.password');

        $this->assertMatchesRegularExpression('/^[A-Za-z2-9]{10}$/', $password);
        $this->assertTrue(Hash::check($password, $p->user->fresh()->password));
        $this->assertSame(0, $p->user->tokens()->count());
        $this->assertTrue(AuditLog::where('action', 'matrimony.member.password_reset')->where('subject_id', $p->user_id)->exists());
    }

    public function test_plans_and_payment_methods_admin(): void
    {
        $this->actAs($this->makeStaff(super: true));
        $feature = Feature::where('key', 'contact_request')->first();

        $id = $this->postJson("$this->api/plans", [
            'code' => 'gold_'.Str::lower(Str::random(4)), 'name' => 'Gold', 'price' => 1999, 'duration_days' => 60, 'is_active' => true, 'is_public' => true,
            'features' => [['feature_id' => $feature->id, 'quota' => 30, 'enabled' => true]],
        ])->assertCreated()->json('result.id');
        $this->assertSame(30, Plan::find($id)->planFeatures()->first()->quota);
        $this->assertSame(Plan::KIND_PLAN, Plan::find($id)->kind);

        // a top-up pack never has a length and must cost something
        $pack = ['code' => 'pack_'.Str::lower(Str::random(4)), 'kind' => 'pack', 'name' => 'More contacts', 'duration_days' => 30, 'is_active' => true, 'is_public' => true,
            'features' => [['feature_id' => $feature->id, 'quota' => 5, 'enabled' => true]]];
        $this->postJson("$this->api/plans", $pack + ['price' => 0])->assertStatus(422);
        $packId = $this->postJson("$this->api/plans", $pack + ['price' => 99])->assertCreated()->json('result.id');
        $this->assertTrue(Plan::find($packId)->isPack());
        $this->assertNull(Plan::find($packId)->duration_days);

        $this->postJson("$this->api/payment-methods", ['key' => 'upay', 'type' => 'manual', 'display_name' => 'Upay', 'is_active' => true])->assertStatus(422);
        $this->postJson("$this->api/payment-methods", ['key' => 'upay', 'type' => 'manual', 'display_name' => 'Upay', 'account_number' => '01XXXXXXXXX', 'is_active' => true])->assertStatus(422);
        $this->postJson("$this->api/payment-methods", ['key' => 'upay', 'type' => 'manual', 'display_name' => 'Upay', 'account_number' => '0170 000-0000', 'is_active' => true])->assertCreated();
        $this->assertSame('01700000000', PaymentMethod::where('key', 'upay')->value('account_number'));
        $this->postJson("$this->api/payment-methods", ['key' => 'rocket_x', 'type' => 'manual', 'display_name' => 'Rocket', 'account_number' => '017000000001', 'is_active' => true])->assertCreated();

        $this->deleteJson("$this->api/plans/".Plan::where('code', 'free')->value('id'))->assertStatus(422);
    }

    public function test_deletion_request_removes_matrimony_data_only(): void
    {
        $p = $this->completeProfile();
        $p->user->joinSite(Site::byKey('pet'));
        $id = DB::table('account_deletion_requests')->insertGetId(['user_id' => $p->user_id, 'site_id' => 2, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $this->actAs($this->makeStaff(super: true));

        $this->postJson("$this->api/deletion-requests/$id/process")->assertOk();

        $this->assertSoftDeleted('mat_profiles', ['id' => $p->id]);
        $this->assertDatabaseMissing('mat_profile_contacts', ['profile_id' => $p->id]);
        $this->assertFalse($p->user->sites()->where('key', 'matrimony')->exists());
        $this->assertTrue($p->user->sites()->where('key', 'pet')->exists());
        $this->assertDatabaseHas('users', ['id' => $p->user_id]);
    }

    public function test_appointments_cannot_overlap_and_dashboard_loads(): void
    {
        $staff = $this->makeStaff(super: true);
        $this->actAs($staff);
        $consultantId = $this->postJson("$this->api/consultants", ['user_id' => $staff->id, 'branch' => 'Dhaka', 'is_active' => true,
            'schedules' => [['weekday' => 0, 'start_time' => '10:00', 'end_time' => '18:00']]])->assertCreated()->json('result.id');
        $member = $this->makeUser();
        $slot = ['user_id' => $member->id, 'consultant_id' => $consultantId, 'mode' => 'online', 'status' => 'confirmed'];

        $this->postJson("$this->api/appointments", $slot + ['start_at' => now()->addDay()->setTime(11, 0), 'end_at' => now()->addDay()->setTime(11, 30)])->assertCreated();
        $this->postJson("$this->api/appointments", $slot + ['start_at' => now()->addDay()->setTime(11, 15), 'end_at' => now()->addDay()->setTime(11, 45)])->assertStatus(422);

        $this->getJson("$this->api/dashboard")->assertOk()->assertJsonStructure(['result' => ['profiles', 'queues', 'revenue', 'subscriptions', 'trend']]);
    }
}
