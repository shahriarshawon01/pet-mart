<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Audit\AuditLog;
use App\Core\Billing\Order;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Models\User;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Report;
use App\Modules\Matrimony\Services\Notifier;
use App\Modules\Matrimony\Services\ProfilePresenter;
use App\Modules\Matrimony\Services\ProfileRules;
use App\Modules\Matrimony\Services\ProfileService;
use App\Rules\BdMobile;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Profile moderation, edits on behalf of clients, and review of edits to live profiles. */
class ProfileAdminController extends AdminController
{
    public function __construct(private ProfileService $profiles, private ProfilePresenter $presenter, private Notifier $notifier) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'status' => ['nullable', 'in:all,draft,pending,active,rejected,hidden,suspended'],
            'gender' => ['nullable', 'in:male,female'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'verified' => ['nullable', 'in:0,1'],
            'created_via' => ['nullable', 'in:self,admin,agent'],
        ]);
        $status = $f['status'] ?? 'pending';

        $page = Profile::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($f['gender'] ?? null, fn ($q, $v) => $q->where('gender', $v))
            ->when(isset($f['verified']), fn ($q) => $f['verified'] ? $q->whereNotNull('verified_at') : $q->whereNull('verified_at'))
            ->when($f['created_via'] ?? null, fn ($q, $v) => $q->where('created_via', $v))
            ->when($f['keyword'] ?? null, function ($q, $kw) {
                $term = $this->like($kw);
                $q->where(fn ($w) => $w->where('profile_code', 'like', $term)->orWhere('display_name', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', $term)));
            })
            ->with(['user:id,phone', 'religion:id,name', 'primaryPhoto.media', 'pendingRevision'])
            ->orderBy($status === 'pending' ? 'submitted_at' : 'created_at', $status === 'pending' ? 'asc' : 'desc')
            ->paginate($this->perPage($request));

        $result = $this->paginated($page, fn (Profile $p) => [
            'id' => $p->id, 'code' => $p->profile_code, 'name' => $p->display_name, 'phone' => $p->user?->phone,
            'gender' => $p->gender->value, 'age' => $p->age(), 'religion' => $p->religion?->name, 'status' => $p->status->value,
            'is_verified' => (bool) $p->verified_at, 'completeness' => $p->completeness_percent, 'created_via' => $p->created_via,
            'has_pending_revision' => (bool) $p->pendingRevision, 'photo' => $p->primaryPhoto?->media?->publicUrl(),
            'submitted_at' => $p->submitted_at?->toIso8601String(), 'created_at' => $p->created_at?->toIso8601String(),
        ]);
        $result['counts'] = Profile::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return $this->ok($result);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $profile = Profile::withTrashed()->with('user:id,name,phone,email,created_at')->findOrFail($id);
        Audit::record('matrimony.profile.viewed_by_staff', $profile);

        return $this->ok([
            'profile' => $this->presenter->own($profile),
            'account' => $profile->user?->only(['id', 'name', 'phone', 'email', 'created_at']),
            'deleted' => $profile->trashed(),
            'revision' => $profile->pendingRevision ? ['id' => $profile->pendingRevision->id, 'changes' => $profile->pendingRevision->changes] : null,
            'reports' => Report::where('target_profile_id', $profile->id)->with('reason:id,name')->latest()->limit(20)->get(['id', 'reason_id', 'note', 'status', 'created_at']),
            'orders' => Order::where('user_id', $profile->user_id)->with('plan:id,name')->latest()->limit(20)->get(['id', 'invoice_no', 'plan_id', 'amount', 'status', 'created_at']),
            'history' => AuditLog::where('subject_type', $profile->getMorphClass())->where('subject_id', $profile->id)->with('actor:id,name')->latest('id')->limit(30)->get(),
        ]);
    }

    /** Creates an account (if needed) and a draft profile for an offline / assisted client. */
    public function store(Request $request): JsonResponse
    {
        $request->validate(['phone' => ['required', 'string', new BdMobile]]);
        $request->merge(['phone' => PhoneNumber::normalize((string) $request->input('phone'))]);
        $data = $request->validate(['phone' => ['required', 'regex:'.PhoneNumber::PATTERN], 'account_name' => ['required', 'string', 'max:100']] + ProfileRules::for('basic', creating: true));

        $user = User::whereIn('phone', PhoneNumber::variants($data['phone']))->first();
        abort_if($user && Profile::where('user_id', $user->id)->exists(), 422, 'This phone number already has a profile.');
        abort_if($user?->isAdmin(), 422, 'Staff accounts cannot have a profile.');

        $profile = DB::transaction(function () use ($user, $data, $request) {
            $user ??= User::create(['name' => $data['account_name'], 'phone' => $data['phone'], 'password' => Hash::make(Str::random(40)), 'type' => 2, 'status' => true]);

            return $this->profiles->createDraft($user, $data, 'admin', $request->user());
        });
        Audit::record('matrimony.profile.created_by_staff', $profile);

        return $this->ok(['id' => $profile->id, 'code' => $profile->profile_code], 'Profile created as a draft.', 201);
    }

    /**
     * Staff edits apply directly (no review), and are audited with the section name.
     * Changing gender or date of birth needs a reason; the member gets an SMS that the biodata was corrected.
     */
    public function updateSection(Request $request, int $id, string $section): JsonResponse
    {
        abort_unless(in_array($section, ProfileRules::SECTIONS, true), 404);
        $profile = Profile::findOrFail($id);
        $data = $request->validate(ProfileRules::for($section));

        $corrected = [];
        if ($section === 'basic') {
            $this->profiles->checkLegalAge($data['gender'] ?? $profile->gender->value, $data['birth_date']);
            if (isset($data['gender']) && $data['gender'] !== $profile->gender->value) {
                $corrected[] = 'gender';
            }
            if (Carbon::parse($data['birth_date'])->toDateString() !== $profile->birth_date?->toDateString()) {
                $corrected[] = 'birth_date';
            }
            if ($corrected) {
                $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']], ['reason.required' => 'Write why the gender or date of birth is being changed.'])['reason'];
            }
        }
        if ($section === 'answers') {
            $data['answers'] = $this->profiles->validAnswers($data['answers']);
        }

        DB::transaction(fn () => $this->profiles->applySection($profile, $section, $data));
        $this->profiles->refreshCompleteness($profile);
        Audit::record('matrimony.profile.edited_by_staff', $profile, ['section' => $section] + ($corrected ? ['corrected' => $corrected, 'reason' => $reason] : []));
        if ($corrected && $profile->user) {
            $this->notifier->sms($profile->user, 'profile_corrected', ['code' => $profile->profile_code]);
        }

        return $this->ok($this->presenter->own($profile->fresh()), 'Saved.');
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $profile = Profile::findOrFail($id);
        if (! in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Rejected, ProfileStatus::Draft], true)) {
            return $this->error('Only pending, draft or rejected profiles can be approved.');
        }
        if ($missing = $this->profiles->missingForSubmit($profile)) {
            return $this->error('The profile is incomplete: '.implode(', ', $missing).'.');
        }

        $profile->update(['status' => ProfileStatus::Active->value, 'approved_by' => $request->user()->id, 'approved_at' => now(), 'rejection_reason' => null]);
        Audit::record('matrimony.profile.approved', $profile);
        $this->notifier->sms($profile->user, 'profile_approved', ['code' => $profile->profile_code]);

        return $this->ok(['id' => $profile->id, 'status' => 'active'], 'Profile approved and visible in search.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];
        $profile = Profile::findOrFail($id);
        if (! in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Active], true)) {
            return $this->error('Only pending or live profiles can be rejected.');
        }

        $profile->update(['status' => ProfileStatus::Rejected->value, 'rejection_reason' => $reason]);
        Audit::record('matrimony.profile.rejected', $profile, ['reason' => $reason]);
        $this->notifier->sms($profile->user, 'profile_rejected', ['code' => $profile->profile_code, 'reason' => $reason]);

        return $this->ok(['id' => $profile->id, 'status' => 'rejected'], 'Profile rejected. The member can see the reason.');
    }

    public function suspend(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['suspend' => ['required', 'boolean'], 'reason' => ['required_if:suspend,true', 'nullable', 'string', 'max:500']]);
        $profile = Profile::findOrFail($id);

        if ($data['suspend']) {
            $profile->update(['status' => ProfileStatus::Suspended->value, 'rejection_reason' => $data['reason']]);
        } else {
            abort_unless($profile->status === ProfileStatus::Suspended, 422, 'This profile is not suspended.');
            $profile->update(['status' => ProfileStatus::Active->value, 'rejection_reason' => null]);
        }
        Audit::record($data['suspend'] ? 'matrimony.profile.suspended' : 'matrimony.profile.unsuspended', $profile, ['reason' => $data['reason'] ?? null]);

        return $this->ok(['id' => $profile->id, 'status' => $profile->status->value], $data['suspend'] ? 'Profile suspended and hidden.' : 'Profile restored.');
    }

    /**
     * Gives the member a new temporary password, shown to the staff member once, to read out on a call to the
     * member's registered number. Every login of the account ends. Used while SMS codes are not live.
     */
    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $user = Profile::findOrFail($id)->user;
        abort_if(! $user || $user->isAdmin(), 422, 'This account cannot be reset here.');

        // No look-alike characters (0/O, 1/l/I), so it can be read out on the phone.
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = collect(range(1, 10))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');

        DB::transaction(function () use ($user, $password) {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $user->tokens()->delete();
        });
        Audit::record('matrimony.member.password_reset', $user, ['reason' => $data['reason']]);

        return $this->ok(['password' => $password], 'New password created. Give it to the member by phone; it is shown only once.');
    }

    public function destroy(int $id): JsonResponse
    {
        $profile = Profile::findOrFail($id);
        $profile->update(['status' => ProfileStatus::Suspended->value]);
        $profile->delete();
        Audit::record('matrimony.profile.deleted', $profile);

        return $this->ok(null, 'Profile deleted.');
    }

    public function revisions(Request $request): JsonResponse
    {
        $page = ProfileRevision::where('status', 'pending')->with('profile:id,profile_code,display_name')->oldest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (ProfileRevision $r) => [
            'id' => $r->id, 'profile_id' => $r->profile_id, 'code' => $r->profile?->profile_code, 'name' => $r->profile?->display_name,
            'sections' => array_keys($r->changes), 'changes' => $r->changes, 'submitted_at' => $r->updated_at?->toIso8601String(),
        ]));
    }

    public function decideRevision(Request $request, int $id, string $action): JsonResponse
    {
        $revision = ProfileRevision::findOrFail($id);
        if ($action === 'approve') {
            $this->profiles->approveRevision($revision, $request->user());

            return $this->ok(null, 'Changes approved and now live.');
        }

        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];
        $this->profiles->rejectRevision($revision, $request->user(), $reason);

        return $this->ok(null, 'Changes rejected.');
    }
}
