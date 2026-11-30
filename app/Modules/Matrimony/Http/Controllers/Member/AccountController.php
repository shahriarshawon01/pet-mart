<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Sites\SiteContext;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Listeners\AdminAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Notification settings and account deletion requests. */
class AccountController extends MatrimonyController
{
    public const EVENTS = ['interest_received', 'contact_request_received', 'contact_request_approved', 'payment_approved', 'plan_expiring', 'new_matches'];

    public function preferences(Request $request, SiteContext $sites): JsonResponse
    {
        $saved = DB::table('notification_preferences')->where(['user_id' => $request->user()->id, 'site_id' => $sites->id()])
            ->get()->mapWithKeys(fn ($r) => ["{$r->event}.{$r->channel}" => (bool) $r->enabled]);

        $out = [];
        foreach (self::EVENTS as $event) {
            foreach (['sms', 'push', 'in_app'] as $channel) {
                $out[$event][$channel] = $saved["{$event}.{$channel}"] ?? true;
            }
        }

        return $this->ok($out);
    }

    public function updatePreferences(Request $request, SiteContext $sites): JsonResponse
    {
        $data = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*.event' => ['required', 'in:'.implode(',', self::EVENTS)],
            'preferences.*.channel' => ['required', 'in:sms,push,in_app'],
            'preferences.*.enabled' => ['required', 'boolean'],
        ]);

        foreach ($data['preferences'] as $p) {
            DB::table('notification_preferences')->updateOrInsert(
                ['user_id' => $request->user()->id, 'site_id' => $sites->id(), 'event' => $p['event'], 'channel' => $p['channel']],
                ['enabled' => $p['enabled'], 'updated_at' => now(), 'created_at' => now()],
            );
        }

        return $this->preferences($request, $sites);
    }

    public function requestDeletion(Request $request, SiteContext $sites): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $exists = DB::table('account_deletion_requests')->where(['user_id' => $request->user()->id, 'site_id' => $sites->id(), 'status' => 'pending'])->exists();

        if (! $exists) {
            $id = DB::table('account_deletion_requests')->insertGetId([
                'user_id' => $request->user()->id, 'site_id' => $sites->id(), 'reason' => $data['reason'] ?? null,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            AdminAlerts::deletionRequested($id, (string) $request->user()->name);
        }

        return $this->ok(null, 'We have received your request. Your profile will be removed within 7 days.', status: 201);
    }
}
