<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Audit\Audit;
use App\Core\Sites\Site;
use App\Models\User;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Question;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and edits biodatas section by section.
 * - Draft / rejected profiles: edits apply immediately.
 * - Active profiles: edits to public sections (ProfileRules::REVIEWED) wait in a revision; the live profile stays visible.
 * - Private sections (preference, contact) always apply immediately.
 */
class ProfileService
{
    public function createDraft(User $user, array $basic, string $via = 'self', ?User $manager = null): Profile
    {
        $this->checkLegalAge($basic['gender'], $basic['birth_date']);

        return DB::transaction(function () use ($user, $basic, $via, $manager) {
            $user->joinSite(Site::byKey('matrimony'));
            $profile = Profile::create($this->basicAttributes($basic) + [
                'user_id' => $user->id,
                'gender' => $basic['gender'],
                'created_via' => $via,
                'managed_by' => $manager?->id,
                'status' => ProfileStatus::Draft->value,
            ]);
            $this->refreshCompleteness($profile);

            return $profile;
        });
    }

    /** Returns ['applied' => bool, 'revision' => ?ProfileRevision]. */
    public function updateSection(Profile $profile, string $section, array $data): array
    {
        if ($section === 'basic') {
            $this->checkLegalAge($data['gender'] ?? $profile->gender->value, $data['birth_date']);
        }
        if ($section === 'answers') {
            $data['answers'] = $this->validAnswers($data['answers']);
        }

        if ($profile->status === ProfileStatus::Active && in_array($section, ProfileRules::REVIEWED, true)) {
            $revision = DB::transaction(function () use ($profile, $section, $data) {
                $revision = ProfileRevision::where('profile_id', $profile->id)->where('status', 'pending')->lockForUpdate()->first()
                    ?? new ProfileRevision(['profile_id' => $profile->id, 'status' => 'pending', 'changes' => []]);
                $revision->changes = array_merge($revision->changes ?? [], [$section => $data]);
                $revision->save();

                return $revision;
            });

            return ['applied' => false, 'revision' => $revision];
        }

        DB::transaction(fn () => $this->applySection($profile, $section, $data));
        $this->refreshCompleteness($profile);

        return ['applied' => true, 'revision' => null];
    }

    public function applySection(Profile $profile, string $section, array $data): void
    {
        match ($section) {
            'basic' => $this->applyBasic($profile, $data),
            'addresses' => $this->applyAddresses($profile, $data),
            'educations' => $this->replaceChildren($profile->educations(), $data['items'], ['education_level_id', 'subject', 'institution', 'passing_year', 'result']),
            'family' => $this->replaceChildren($profile->familyMembers(), $data['items'], ['relation', 'occupation_id', 'occupation_detail', 'is_alive', 'marital_status', 'note']),
            'answers' => $this->applyAnswers($profile, $data['answers']),
            'preference' => $this->applyPreference($profile, $data),
            'contact' => $profile->contact()->updateOrCreate(['profile_id' => $profile->id], [
                // Stored in one form (01XXXXXXXXX) whatever spacing or +88 the member typed.
                'phone' => PhoneNumber::local($data['phone']),
                'email' => $data['email'] ?? null,
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_relation' => $data['guardian_relation'] ?? null,
                'guardian_phone' => empty($data['guardian_phone']) ? null : PhoneNumber::local($data['guardian_phone']),
                'show_guardian_instead' => (bool) ($data['show_guardian_instead'] ?? false),
            ]),
        };
    }

    /** What is still missing before the profile can be submitted (empty = ready). */
    public function missingForSubmit(Profile $profile): array
    {
        $missing = [];
        if (! $profile->presentAddress()->exists()) {
            $missing[] = 'addresses';
        }
        if (! $profile->contact()->exists()) {
            $missing[] = 'contact';
        }
        foreach (Question::where('is_active', true)->where('is_required', true)->pluck('id', 'key') as $key => $id) {
            if (! $profile->answers()->where('question_id', $id)->exists()) {
                $missing[] = 'answers.'.$key;
            }
        }

        return $missing;
    }

    public function submit(Profile $profile): Profile
    {
        if (! in_array($profile->status, [ProfileStatus::Draft, ProfileStatus::Rejected], true)) {
            throw ValidationException::withMessages(['status' => 'Only a draft or rejected profile can be submitted.']);
        }
        if ($missing = $this->missingForSubmit($profile)) {
            throw ValidationException::withMessages(['missing' => $missing]);
        }

        $profile->update(['status' => ProfileStatus::Pending->value, 'submitted_at' => now(), 'rejection_reason' => null]);

        return $profile;
    }

    public function approveRevision(ProfileRevision $revision, User $admin): void
    {
        DB::transaction(function () use ($revision, $admin) {
            $revision = ProfileRevision::whereKey($revision->id)->lockForUpdate()->firstOrFail();
            abort_unless($revision->status === 'pending', 422, 'This change has already been reviewed.');

            foreach ($revision->changes as $section => $data) {
                $this->applySection($revision->profile, $section, $data);
            }
            $revision->update(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
            Audit::record('matrimony.revision.approved', $revision, ['sections' => array_keys($revision->changes)], $admin);
        });
        $this->refreshCompleteness($revision->profile);
    }

    public function rejectRevision(ProfileRevision $revision, User $admin, string $reason): void
    {
        abort_unless($revision->status === 'pending', 422, 'This change has already been reviewed.');
        $revision->update(['status' => 'rejected', 'rejection_reason' => $reason, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
        Audit::record('matrimony.revision.rejected', $revision, ['reason' => $reason], $admin);
    }

    /** Rough completeness score (0–100) used to nudge members; stored for sorting and dashboards. */
    public function refreshCompleteness(Profile $profile): int
    {
        $checks = [
            'basic' => (bool) $profile->religion_id,
            'about' => filled($profile->about),
            'height' => (bool) $profile->height_cm,
            'occupation' => (bool) $profile->occupation_id,
            'address' => $profile->presentAddress()->exists(),
            'education' => $profile->educations()->exists(),
            'family' => $profile->familyMembers()->exists(),
            'answers' => $profile->answers()->exists(),
            'preference' => $profile->preference()->exists(),
            'contact' => $profile->contact()->exists(),
            'photo' => $profile->photos()->exists(),
            'verified' => (bool) $profile->verified_at,
        ];
        $score = (int) round(100 * count(array_filter($checks)) / count($checks));
        $profile->forceFill(['completeness_percent' => $score])->saveQuietly();

        return $score;
    }

    public function checkLegalAge(string $gender, string $birthDate): void
    {
        $min = $gender === 'male' ? 21 : 18;
        if (now()->diffInYears($birthDate, true) < $min) {
            throw ValidationException::withMessages(['birth_date' => "The minimum age for marriage is {$min}."]);
        }
    }

    /**
     * Saves the basic section. A gender change also withdraws pending interests and cancels pending
     * contact requests, since they were made for the other gender's matches.
     */
    private function applyBasic(Profile $profile, array $data): void
    {
        $from = $profile->gender->value;
        $profile->update($this->basicAttributes($data) + (isset($data['gender']) ? ['gender' => $data['gender']] : []));

        if (isset($data['gender']) && $data['gender'] !== $from) {
            $mine = fn ($q, string $a, string $b) => $q->where($a, $profile->id)->orWhere($b, $profile->id);
            $interests = Interest::where('status', 'pending')->where(fn ($q) => $mine($q, 'sender_profile_id', 'receiver_profile_id'))->update(['status' => 'withdrawn']);
            $requests = ContactRequest::where('status', 'pending')->where(fn ($q) => $mine($q, 'requester_profile_id', 'target_profile_id'))->update(['status' => 'cancelled']);
            Audit::record('matrimony.profile.gender_changed', $profile, [
                'from' => $from, 'to' => $data['gender'], 'interests_withdrawn' => $interests, 'contact_requests_cancelled' => $requests,
            ]);
        }
    }

    private function basicAttributes(array $d): array
    {
        $married = ($d['marital_status'] ?? 'never_married') !== 'never_married';

        return [
            'display_name' => $d['display_name'],
            'created_for' => $d['created_for'],
            'birth_date' => $d['birth_date'],
            'height_cm' => $d['height_cm'] ?? null,
            'weight_kg' => $d['weight_kg'] ?? null,
            'blood_group' => $d['blood_group'] ?? null,
            'religion_id' => $d['religion_id'],
            'caste_id' => $d['caste_id'] ?? null,
            'marital_status' => $d['marital_status'],
            'children_count' => $married ? (int) ($d['children_count'] ?? 0) : 0,
            'occupation_id' => $d['occupation_id'] ?? null,
            'occupation_detail' => $d['occupation_detail'] ?? null,
            'income_range_id' => $d['income_range_id'] ?? null,
            'family_type' => $d['family_type'] ?? null,
            'family_economic_status' => $d['family_economic_status'] ?? null,
            'about' => $d['about'] ?? null,
        ];
    }

    private function applyAddresses(Profile $profile, array $data): void
    {
        foreach (['present', 'permanent'] as $type) {
            if (empty($data[$type])) {
                $type === 'permanent' && $profile->addresses()->where('type', 'permanent')->delete();

                continue;
            }
            $profile->addresses()->updateOrCreate(['type' => $type], [
                'country_id' => $data[$type]['country_id'],
                'location_id' => $data[$type]['location_id'] ?? null,
                'address_line' => $data[$type]['address_line'] ?? null,
                'residency_status' => $data[$type]['residency_status'] ?? null,
            ]);
        }
    }

    private function replaceChildren($relation, array $items, array $fields): void
    {
        $relation->delete();
        foreach (array_values($items) as $i => $item) {
            $relation->create(array_intersect_key($item, array_flip($fields)) + ['sort_order' => $i]);
        }
    }

    /** Keeps only answers to active questions, checked against the question type and options. */
    public function validAnswers(array $answers): array
    {
        $questions = Question::where('is_active', true)->get()->keyBy('key');
        $clean = [];
        foreach ($answers as $key => $value) {
            $q = $questions->get($key);
            if (! $q) {
                throw ValidationException::withMessages(["answers.$key" => 'Unknown question.']);
            }
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $ok = match ($q->type) {
                'select' => is_string($value) && in_array($value, (array) $q->options, true),
                'multiselect' => is_array($value) && ! array_diff($value, (array) $q->options),
                'boolean' => is_bool($value) || in_array($value, [0, 1, '0', '1'], true),
                'number' => is_numeric($value),
                default => is_string($value) && mb_strlen($value) <= 2000,
            };
            if (! $ok) {
                throw ValidationException::withMessages(["answers.$key" => "Choose a valid answer for \"{$q->label}\"."]);
            }
            $clean[$key] = $value;
        }

        return $clean;
    }

    private function applyAnswers(Profile $profile, array $answers): void
    {
        $ids = Question::whereIn('key', array_keys($answers))->pluck('id', 'key');
        $profile->answers()->whereNotIn('question_id', $ids->values())->delete();
        foreach ($answers as $key => $value) {
            $profile->answers()->updateOrCreate(['question_id' => $ids[$key]], ['value' => is_array($value) ? json_encode($value) : (string) $value]);
        }
    }

    private function applyPreference(Profile $profile, array $d): void
    {
        $profile->preference()->updateOrCreate(['profile_id' => $profile->id], array_intersect_key($d, array_flip(['age_min', 'age_max', 'height_min_cm', 'height_max_cm', 'note'])));
        $profile->prefReligions()->sync($d['religion_ids'] ?? []);
        $profile->prefEducationLevels()->sync($d['education_level_ids'] ?? []);
        $profile->prefLocations()->sync($d['location_ids'] ?? []);
        DB::table('mat_pref_marital_statuses')->where('profile_id', $profile->id)->delete();
        DB::table('mat_pref_marital_statuses')->insert(array_map(fn ($s) => ['profile_id' => $profile->id, 'marital_status' => $s], array_unique($d['marital_statuses'] ?? [])));
    }
}
