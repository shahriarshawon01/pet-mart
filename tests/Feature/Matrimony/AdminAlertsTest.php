<?php

namespace Tests\Feature\Matrimony;

use App\Core\Media\Media;
use App\Modules\Matrimony\Models\ProfilePhoto;
use App\Modules\Matrimony\Models\Verification;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\MatrimonyFixtures;
use Tests\TestCase;

class AdminAlertsTest extends TestCase
{
    use DatabaseTransactions, MatrimonyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->useMatrimony();
    }

    public function test_verification_alert_reaches_only_permitted_staff_and_is_resolved_by_the_decision(): void
    {
        $checker = $this->makeStaff(['matrimony_verification_view', 'matrimony_verification_approve']);
        $other = $this->makeStaff(['matrimony_payment_view']);
        $profile = $this->makeProfile(['display_name' => 'Rina Akter']);

        $v = Verification::create(['profile_id' => $profile->id, 'nid_number' => '1234567890', 'status' => 'pending']);

        $this->assertSame(1, $checker->unreadNotifications()->where('subject_key', "mat_verification:{$v->id}")->count());
        $this->assertSame(0, $other->notifications()->count());

        $this->actingAs($checker, 'web');
        $res = $this->getJson('/api/v1/admin/notifications?site=matrimony')->assertOk();
        $this->assertSame('matrimony', $res->json('result.data.0.site'));
        $this->assertSame('/admin/matrimony/verifications', $res->json('result.data.0.link'));
        $this->assertSame('pending', $res->json('result.data.0.status'));
        $this->assertStringContainsString($profile->profile_code, $res->json('result.data.0.message'));
        $this->assertSame(1, $res->json('result.unread_by_site.matrimony'));
        $this->assertSame([], $this->getJson('/api/v1/admin/notifications?site=pet')->json('result.data'));

        $summary = $this->getJson('/api/v1/admin/notifications/summary')->assertOk();
        $this->assertGreaterThanOrEqual(1, $summary->json('result.badges.matrimony_verification'));

        $this->postJson("/api/v1/admin/matrimony/verifications/{$v->id}/approve")->assertOk();
        $this->assertSame(0, $checker->unreadNotifications()->where('subject_key', "mat_verification:{$v->id}")->count());
        $this->assertSame('approved', $this->getJson('/api/v1/admin/notifications?site=matrimony')->json('result.data.0.status'));
    }

    public function test_photos_from_one_member_share_one_alert(): void
    {
        $staff = $this->makeStaff(['matrimony_photo_view']);
        $profile = $this->makeProfile();
        $media = fn () => Media::create(['site_id' => 2, 'purpose' => 'profile-photo', 'disk' => 'public', 'path' => 'x/'.uniqid().'.png', 'visibility' => 'public', 'mime' => 'image/png']);

        ProfilePhoto::create(['profile_id' => $profile->id, 'media_id' => $media()->id, 'status' => 'pending']);
        $second = ProfilePhoto::create(['profile_id' => $profile->id, 'media_id' => $media()->id, 'status' => 'pending']);

        $alerts = $staff->unreadNotifications()->where('subject_key', "mat_photos:{$profile->id}")->get();
        $this->assertCount(1, $alerts);
        $this->assertSame('2 photos to review', $alerts->first()->data['title']);

        ProfilePhoto::where('profile_id', $profile->id)->where('id', '!=', $second->id)->first()->update(['status' => 'approved']);
        $this->assertSame(1, $staff->unreadNotifications()->count(), 'one photo still waits');
        $second->update(['status' => 'approved']);
        $this->assertSame(0, $staff->unreadNotifications()->count());
    }
}
