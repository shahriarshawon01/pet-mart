<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Sites\SiteContext;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sends member notifications by SMS using the site's editable templates (sms_templates),
 * respecting each member's notification preferences, and logs every attempt in sms_logs.
 * A failed SMS never breaks the action that triggered it.
 */
class Notifier
{
    public function __construct(private SmsSender $sms, private SiteContext $sites) {}

    public function sms(User $user, string $template, array $vars = []): void
    {
        $siteId = $this->sites->id();

        $disabled = DB::table('notification_preferences')->where([
            'user_id' => $user->id, 'site_id' => $siteId, 'event' => $template, 'channel' => 'sms', 'enabled' => false,
        ])->exists();
        $body = DB::table('sms_templates')->where(['site_id' => $siteId, 'key' => $template, 'status' => true])->value('body_bn');
        if ($disabled || ! $body) {
            return;
        }

        $text = strtr($body, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
        $logId = DB::table('sms_logs')->insertGetId([
            'site_id' => $siteId, 'user_id' => $user->id, 'phone' => $user->phone, 'template' => $template,
            'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            $sent = $this->sms->send($user->phone, $text);
            DB::table('sms_logs')->where('id', $logId)->update(['status' => $sent ? 'sent' : 'failed', 'updated_at' => now()]);
        } catch (Throwable $e) {
            report($e);
            DB::table('sms_logs')->where('id', $logId)->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => now()]);
        }
    }
}
