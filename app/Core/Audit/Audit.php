<?php

namespace App\Core\Audit;

use App\Core\Sites\SiteContext;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records who did what to which record. Use for every admin write and every view of sensitive data:
 *   Audit::record('matrimony.profile.approved', $profile, ['note' => '...']);
 */
class Audit
{
    public static function record(string $action, ?Model $subject = null, array $meta = [], ?User $actor = null): AuditLog
    {
        $actor ??= auth()->user();

        return AuditLog::create([
            'site_id' => app(SiteContext::class)->id(),
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
