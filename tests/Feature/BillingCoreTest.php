<?php

namespace Tests\Feature;

use App\Core\Billing\BillingException;
use App\Core\Billing\EntitlementService;
use App\Core\Billing\Feature;
use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\QuotaExceededException;
use App\Core\Billing\Subscription;
use App\Core\Billing\SubscriptionService;
use App\Core\Sites\SiteContext;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingCoreTest extends TestCase
{
    use DatabaseTransactions;

    private Feature $contact;

    private Feature $highlight;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        app(SiteContext::class)->set('matrimony');

        $this->contact = Feature::create(['key' => 'contact_request_'.Str::random(4), 'name' => 'Contact requests', 'type' => 'quota']);
        $this->highlight = Feature::create(['key' => 'highlight_'.Str::random(4), 'name' => 'Highlight', 'type' => 'boolean']);
    }

    private function plan(string $code, float $price, ?int $contacts, ?int $days = 30): Plan
    {
        $plan = Plan::create(['code' => $code.'_'.Str::random(4), 'name' => ucfirst($code), 'price' => $price, 'duration_days' => $days]);
        $plan->planFeatures()->create(['feature_id' => $this->contact->id, 'quota' => $contacts]);
        $plan->planFeatures()->create(['feature_id' => $this->highlight->id, 'enabled' => true]);

        return $plan;
    }

    private function user(int $type = 2): User
    {
        return User::create([
            'name' => 'U '.Str::random(4), 'phone' => '+88019'.random_int(10000000, 99999999), 'email' => Str::random(8).'@example.com',
            'password' => Hash::make('secret123'), 'type' => $type, 'status' => true, 'role_id' => $type === 1 ? Role::SUPER_ADMIN_ID : null,
        ]);
    }

    private function bkash(): PaymentMethod
    {
        return PaymentMethod::create(['key' => 'bkash_'.Str::random(4), 'type' => 'manual', 'display_name' => 'bKash', 'account_number' => '01XXXXXXXXX']);
    }

    private function shot(): UploadedFile
    {
        return UploadedFile::fake()->image('receipt.png', 400, 800);
    }

    public function test_quota_is_spent_once_per_subject_and_then_runs_out(): void
    {
        $user = $this->user();
        app(SubscriptionService::class)->grant($user, $this->plan('basic', 500, 2), $this->user(1));
        $svc = app(EntitlementService::class);
        [$a, $b, $c] = [$this->user(), $this->user(), $this->user()];

        $this->assertTrue($svc->consume($user, $this->contact->key, $a));
        $this->assertFalse($svc->consume($user, $this->contact->key, $a), 'same subject again is free');
        $this->assertTrue($svc->consume($user, $this->contact->key, $b));
        $this->assertFalse($svc->allows($user, $this->contact->key));

        $this->expectException(QuotaExceededException::class);
        $svc->consume($user, $this->contact->key, $c);
    }

    public function test_unlimited_quota_and_plan_snapshot(): void
    {
        $user = $this->user();
        $plan = $this->plan('vip', 9000, null, null);
        $sub = app(SubscriptionService::class)->grant($user, $plan, $this->user(1));

        $plan->update(['name' => 'Renamed later']);
        $plan->planFeatures()->update(['quota' => 1]);

        $this->assertNull($sub->ends_at);
        $this->assertSame('Vip', $sub->fresh()->plan_snapshot['name']);
        foreach (range(1, 5) as $_) {
            $this->assertTrue(app(EntitlementService::class)->consume($user, $this->contact->key, $this->user()));
        }
        $summary = app(EntitlementService::class)->summary($user);
        $this->assertNull($summary[$this->contact->key]['remaining']);
        $this->assertSame(5, $summary[$this->contact->key]['used']);
    }

    public function test_free_plan_is_used_when_member_has_no_subscription(): void
    {
        // Reuse the seeded free plan if there is one (members' subscriptions point at it, so it cannot be deleted).
        $free = Plan::firstOrCreate(['code' => Plan::FREE_CODE], ['name' => 'Free', 'price' => 0, 'duration_days' => null, 'is_public' => false]);
        $free->update(['is_active' => true]);
        $free->planFeatures()->create(['feature_id' => $this->contact->id, 'quota' => 1]);
        $user = $this->user();

        $this->assertTrue(app(EntitlementService::class)->allows($user, $this->contact->key));
        $this->assertSame('free', Subscription::where('user_id', $user->id)->value('source'));
        $this->assertFalse(app(EntitlementService::class)->allows($user, $this->highlight->key));
    }

    public function test_manual_payment_approval_activates_plan_and_carries_over_previous(): void
    {
        $user = $this->user();
        $admin = $this->user(1);
        $old = app(SubscriptionService::class)->grant($user, $this->plan('basic', 500, 1), $admin);
        $plan = $this->plan('gold', 1500, 10);
        $svc = app(ManualPaymentService::class);

        $payment = $svc->submit($user, $plan, $this->bkash(), '01711111111', ' abc123xyz ', $this->shot());

        $this->assertSame('ABC123XYZ', $payment->transaction_id);
        $this->assertSame('1500.00', (string) $payment->amount);
        $this->assertSame('pending', $payment->order->status);
        $this->assertMatchesRegularExpression('/^MATRIMONY-\d{6}-\d{6}$/', $payment->order->fresh()->invoice_no);
        $this->assertSame('private', $payment->proof->visibility);

        $sub = $svc->approve($payment, $admin);

        $this->assertSame('paid', $payment->order->fresh()->status);
        $this->assertSame($plan->id, $sub->plan_id);
        $this->assertSame('expired', $old->fresh()->status);
        // the unused credit of the running plan carries over: 10 + 1
        $this->assertSame(11, app(EntitlementService::class)->summary($user)[$this->contact->key]['remaining']);

        $this->expectException(BillingException::class);
        $svc->approve($payment, $admin);
    }

    public function test_reused_transaction_id_and_too_many_pending_are_refused(): void
    {
        $user = $this->user();
        $plan = $this->plan('gold', 1500, 10);
        $method = $this->bkash();
        $svc = app(ManualPaymentService::class);

        $svc->submit($user, $plan, $method, '01711111111', 'TRX1', $this->shot());
        try {
            $svc->submit($this->user(), $plan, $method, '01722222222', 'trx1', $this->shot());
            $this->fail('Reused TrxID was accepted');
        } catch (BillingException $e) {
            $this->assertStringContainsString('already been submitted', $e->getMessage());
        }

        $svc->submit($user, $plan, $method, '01711111111', 'TRX2', $this->shot());
        $svc->submit($user, $plan, $method, '01711111111', 'TRX3', $this->shot());
        $this->expectException(BillingException::class);
        $svc->submit($user, $plan, $method, '01711111111', 'TRX4', $this->shot());
    }

    public function test_same_screenshot_is_flagged_and_rejection_cancels_order(): void
    {
        $plan = $this->plan('gold', 1500, 10);
        $method = $this->bkash();
        $svc = app(ManualPaymentService::class);
        $file = $this->shot();
        $copy = new UploadedFile($file->getRealPath(), 'again.png', 'image/png', null, true);

        $first = $svc->submit($this->user(), $plan, $method, '01711111111', 'TRXA', $file);
        $second = $svc->submit($this->user(), $plan, $method, '01722222222', 'TRXB', $copy);

        $this->assertSame([$first->id], $svc->duplicatesOf($second)->pluck('id')->all());

        $svc->reject($second, $this->user(1), 'Screenshot was already used for another payment.');
        $this->assertSame('rejected', $second->fresh()->status);
        $this->assertSame('cancelled', $second->order->fresh()->status);
    }

    public function test_billing_rows_are_site_scoped_and_expiry_command_works(): void
    {
        $user = $this->user();
        $sub = app(SubscriptionService::class)->grant($user, $this->plan('short', 100, 1, 1), $this->user(1));
        $sub->update(['ends_at' => now()->subMinute()]);

        app(SiteContext::class)->set('pet');
        $this->assertFalse(Subscription::whereKey($sub->id)->exists());
        app(SiteContext::class)->set('matrimony');

        $this->artisan('billing:expire-subscriptions')->assertSuccessful();
        $this->assertSame('expired', $sub->fresh()->status);
    }
}
