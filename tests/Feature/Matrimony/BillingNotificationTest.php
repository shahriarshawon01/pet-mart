<?php

namespace Tests\Feature\Matrimony;

use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\Payment;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\SubscriptionService;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeSms;
use Tests\Support\MatrimonyFixtures;
use Tests\TestCase;

class BillingNotificationTest extends TestCase
{
    use DatabaseTransactions, MatrimonyFixtures;

    private FakeSms $sms;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Cache::flush();
        $this->sms = new FakeSms;
        $this->app->instance(SmsSender::class, $this->sms);
        $this->useMatrimony();
    }

    private function submit(string $trx): Payment
    {
        $method = PaymentMethod::firstOrCreate(['key' => 'bkash_n'], ['type' => 'manual', 'display_name' => 'bKash', 'account_number' => '01XXXXXXXXX', 'is_active' => true]);

        return app(ManualPaymentService::class)->submit($this->makeUser(), Plan::where('code', 'basic')->first(), $method, '01711111111', $trx, UploadedFile::fake()->image('r.png', 400, 800));
    }

    public function test_member_gets_sms_when_payment_is_approved_or_rejected(): void
    {
        $approved = $this->submit('TRX'.Str::random(8));
        app(ManualPaymentService::class)->approve($approved, $this->makeStaff(super: true));

        $log = DB::table('sms_logs')->where('user_id', $approved->order->user_id)->where('template', 'payment_approved')->first();
        $this->assertNotNull($log);
        $this->assertSame('sent', $log->status);
        $this->assertStringContainsString($approved->order->fresh()->invoice_no, $this->sms->sent[0]['message']);

        $rejected = $this->submit('TRX'.Str::random(8));
        app(ManualPaymentService::class)->reject($rejected, $this->makeStaff(super: true), 'TrxID not found in bKash statement.');
        $this->assertTrue(DB::table('sms_logs')->where('user_id', $rejected->order->user_id)->where('template', 'payment_rejected')->exists());
    }

    public function test_member_can_turn_off_sms_for_an_event(): void
    {
        $payment = $this->submit('TRX'.Str::random(8));
        DB::table('notification_preferences')->insert([
            'user_id' => $payment->order->user_id, 'site_id' => 2, 'event' => 'payment_approved', 'channel' => 'sms', 'enabled' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        app(ManualPaymentService::class)->approve($payment, $this->makeStaff(super: true));
        $this->assertSame([], $this->sms->sent);
    }

    public function test_expiry_reminder_is_sent_once(): void
    {
        $user = $this->makeUser();
        $sub = app(SubscriptionService::class)->grant($user, Plan::where('code', 'basic')->first(), $this->makeStaff(super: true));
        $sub->update(['ends_at' => now()->addDays(7)->setTime(12, 0)]);

        $this->assertSame(1, app(SubscriptionService::class)->remindExpiring([7]));
        $this->assertSame(0, app(SubscriptionService::class)->remindExpiring([7]));
        $this->assertTrue(DB::table('sms_logs')->where('user_id', $user->id)->where('template', 'plan_expiring')->exists());
    }
}
