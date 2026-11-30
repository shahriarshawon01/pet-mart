<?php

namespace App\Modules\Matrimony\Listeners;

use App\Core\Billing\Payment;
use App\Core\Sites\Site;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfilePhoto;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Report;
use App\Modules\Matrimony\Models\SuccessStory;
use App\Modules\Matrimony\Models\Verification;
use App\Notifications\AdminAlert;
use App\Services\AdminNotifier;

/**
 * Admin bell alerts for matrimony work queues. Wired to model events, so an item raises an alert however it is
 * created, and the alert is resolved as soon as the item leaves the "pending" state (approved, rejected, …).
 * Only staff with the queue's view permission receive it.
 */
class AdminAlerts
{
    public static function register(): void
    {
        // Profiles: submitted (draft/rejected → pending), resolved when moderated
        Profile::updated(function (Profile $p) {
            if (! $p->wasChanged('status')) {
                return;
            }
            $key = "mat_profile:{$p->id}";
            if ($p->status === ProfileStatus::Pending) {
                $again = $p->getOriginal('status') === ProfileStatus::Rejected;
                self::send('matrimony_profile_view', 'mat_profile_submitted', $key,
                    $again ? 'Profile resubmitted after rejection' : 'New profile to review',
                    self::who($p), '/admin/matrimony/profiles', [self::label($p->created_for) ? 'For: '.self::label($p->created_for) : null]);
            } elseif (self::wasPending($p)) {
                AdminNotifier::resolve($key);
            }
        });

        // Edits to approved profiles
        ProfileRevision::saved(function (ProfileRevision $r) {
            $key = "mat_revision:{$r->id}";
            if ($r->status === 'pending' && ($r->wasRecentlyCreated || $r->wasChanged('changes'))) {
                $sections = implode(', ', array_map([self::class, 'label'], array_keys($r->changes ?? [])));
                self::send('matrimony_profile_view', 'mat_revision_submitted', $key, 'Profile change to review',
                    self::who($r->profile), '/admin/matrimony/profiles', [$sections ? "Changed: {$sections}" : null]);
            } elseif ($r->wasChanged('status') && $r->getOriginal('status') === 'pending') {
                AdminNotifier::resolve($key);
            }
        });

        // Photos: one alert per member while they have photos waiting
        ProfilePhoto::created(function (ProfilePhoto $ph) {
            if ($ph->status !== 'pending') {
                return;
            }
            $waiting = ProfilePhoto::where('profile_id', $ph->profile_id)->where('status', 'pending')->count();
            self::send('matrimony_photo_view', 'mat_photo_submitted', "mat_photos:{$ph->profile_id}",
                $waiting > 1 ? "{$waiting} photos to review" : 'New photo to review',
                self::who($ph->profile), '/admin/matrimony/photos', [], $ph->media?->publicUrl());
        });
        ProfilePhoto::updated(function (ProfilePhoto $ph) {
            if ($ph->wasChanged('status') && ! ProfilePhoto::where('profile_id', $ph->profile_id)->where('status', 'pending')->exists()) {
                AdminNotifier::resolve("mat_photos:{$ph->profile_id}");
            }
        });

        Verification::created(function (Verification $v) {
            if ($v->status === 'pending') {
                self::send('matrimony_verification_view', 'mat_verification_submitted', "mat_verification:{$v->id}",
                    'NID verification submitted', self::who($v->profile), '/admin/matrimony/verifications');
            }
        });
        Verification::updated(fn (Verification $v) => self::resolveIfDecided($v, "mat_verification:{$v->id}"));

        Report::created(function (Report $r) {
            $r->loadMissing(['target', 'reporter', 'reason']);
            self::send('matrimony_report_view', 'mat_report_submitted', "mat_report:{$r->id}", 'Profile reported',
                self::who($r->target), '/admin/matrimony/reports',
                [$r->reason?->name, $r->reporter ? 'By '.$r->reporter->profile_code : null]);
        });
        Report::updated(fn (Report $r) => self::resolveIfDecided($r, "mat_report:{$r->id}"));

        SuccessStory::created(function (SuccessStory $s) {
            if ($s->status === 'pending') {
                self::send('matrimony_story_view', 'mat_story_submitted', "mat_story:{$s->id}", 'Success story to review',
                    '“'.$s->title.'”', '/admin/matrimony/stories', [$s->profile ? 'By '.$s->profile->profile_code : null]);
            }
        });
        SuccessStory::updated(fn (SuccessStory $s) => self::resolveIfDecided($s, "mat_story:{$s->id}"));

        // Manual payments (only matrimony orders)
        Payment::created(function (Payment $pay) {
            $order = $pay->order()->withoutGlobalScopes()->with(['plan', 'user'])->first();
            if ($pay->status !== 'pending' || ! $order || (int) $order->site_id !== (int) Site::byKey('matrimony')?->id) {
                return;
            }
            $amount = '৳'.number_format((float) $pay->amount);
            self::send('matrimony_payment_view', 'mat_payment_submitted', "payment:{$pay->id}", 'Payment to verify',
                trim(($order->user?->name ?? 'Member').' · '.$amount.' · '.($order->plan?->name ?? '')), '/admin/matrimony/payments',
                [$pay->method?->display_name, 'TrxID '.$pay->transaction_id]);
        });
        Payment::updated(fn (Payment $pay) => self::resolveIfDecided($pay, "payment:{$pay->id}"));
    }

    /** Account deletion requests are plain DB rows (no model), so the controllers call these directly. */
    public static function deletionRequested(int $requestId, string $name): void
    {
        self::send('matrimony_account_view', 'mat_deletion_requested', "deletion:{$requestId}", 'Account deletion request',
            $name, '/admin/matrimony/deletion-requests');
    }

    public static function deletionHandled(int $requestId): void
    {
        AdminNotifier::resolve("deletion:{$requestId}");
    }

    private static function send(string $permission, string $kind, string $subject, string $title, string $message, string $link, array $meta = [], ?string $image = null): void
    {
        AdminNotifier::alert($permission, new AdminAlert('matrimony', $kind, $subject, $title, $message, $link, $meta, $image), $subject);
    }

    private static function resolveIfDecided($model, string $subject): void
    {
        if ($model->wasChanged('status') && $model->getOriginal('status') === 'pending') {
            AdminNotifier::resolve($subject);
        }
    }

    private static function wasPending(Profile $p): bool
    {
        $old = $p->getOriginal('status');

        return ($old instanceof ProfileStatus ? $old : ProfileStatus::tryFrom((string) $old)) === ProfileStatus::Pending;
    }

    private static function who(?Profile $p): string
    {
        return $p ? "{$p->display_name} · {$p->profile_code}" : 'Member';
    }

    public static function label(?string $value): string
    {
        return $value ? ucfirst(str_replace('_', ' ', $value)) : '';
    }
}
