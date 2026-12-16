<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Media\MediaService;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfilePhoto;
use Illuminate\Support\Facades\DB;

/**
 * Turns profiles into API output with privacy rules applied:
 * never the user id, phone, email, street address or NID; photos only when allowed; contact only via AccessPolicy.
 */
class ProfilePresenter
{
    public function __construct(private AccessPolicy $access, private MediaService $media, private PhotoPreview $preview) {}

    public function card(Profile $p, ?Profile $viewer): array
    {
        $photos = $this->access->canSeePhotos($viewer, $p);
        $address = $p->presentAddress;

        return [
            'code' => $p->profile_code,
            'name' => $viewer ? $p->display_name : $this->initials($p->display_name),
            'gender' => $p->gender->value,
            'age' => $p->age(),
            'height_cm' => $p->height_cm,
            'marital_status' => $p->marital_status->value,
            'religion' => $this->lookup($p->religion),
            'occupation' => $this->lookup($p->occupation),
            'location' => $address ? array_filter(['location' => $this->lookup($address->location), 'country' => $this->lookup($address->country)]) : null,
            'is_verified' => (bool) $p->verified_at,
            'photo' => $photos ? $p->primaryPhoto?->media?->publicUrl() : null,
            'photo_locked' => $locked = ! $photos && $p->primaryPhoto !== null,
            // Blurred 16 px hint for locked photos; the real URL is never sent.
            'photo_preview' => $locked ? $this->preview->for($p->primaryPhoto->media) : null,
            'photo_lock' => $locked ? $this->access->photoLockReason($viewer, $p) : null,
        ];
    }

    public function detail(Profile $p, ?Profile $viewer): array
    {
        $p->loadMissing(['caste', 'incomeRange', 'educations.level', 'familyMembers.occupation', 'answers.question', 'permanentAddress.location', 'permanentAddress.country', 'approvedPhotos.media']);
        $photos = $this->access->canSeePhotos($viewer, $p);

        $data = $this->card($p, $viewer) + [
            'created_for' => $p->created_for,
            'weight_kg' => $p->weight_kg,
            'blood_group' => $p->blood_group,
            'caste' => $this->lookup($p->caste),
            'children_count' => $p->children_count,
            'occupation_detail' => $p->occupation_detail,
            'income_range' => $this->lookup($p->incomeRange),
            'family_type' => $p->family_type,
            'family_economic_status' => $p->family_economic_status,
            'about' => $p->about,
            'permanent_location' => $p->permanentAddress ? array_filter(['location' => $this->lookup($p->permanentAddress->location), 'country' => $this->lookup($p->permanentAddress->country)]) : null,
            'educations' => $p->educations->map(fn ($e) => ['level' => $this->lookup($e->level), 'subject' => $e->subject, 'institution' => $e->institution, 'passing_year' => $e->passing_year, 'result' => $e->result])->values(),
            'family' => $p->familyMembers->map(fn ($m) => ['relation' => $m->relation, 'occupation' => $this->lookup($m->occupation), 'occupation_detail' => $m->occupation_detail, 'is_alive' => $m->is_alive, 'marital_status' => $m->marital_status, 'note' => $m->note])->values(),
            'answers' => $p->answers->filter(fn ($a) => $a->question?->is_active)->map(fn ($a) => [
                'key' => $a->question->key, 'section' => $a->question->section, 'question' => $a->question->label, 'question_bn' => $a->question->label_bn,
                'value' => $a->question->type === 'multiselect' ? json_decode($a->value, true) : $a->value,
            ])->values(),
            'photos' => $photos ? $p->approvedPhotos->map(fn (ProfilePhoto $ph) => $ph->media?->publicUrl())->filter()->values() : [],
            'photo_count' => $p->approvedPhotos->count(),
            'last_active_at' => $p->last_active_at?->toIso8601String(),
        ];

        if ($viewer && $viewer->id !== $p->id) {
            $request = $this->access->contactRequest($viewer, $p);
            $data['contact'] = [
                'status' => $request?->status ?? 'locked',
                'details' => $request?->status === 'approved' ? $this->access->revealContact($viewer, $p) : null,
            ];
            $data['connected'] = $this->access->isConnected($viewer, $p);
        }

        return $data;
    }

    /** The owner's own full profile, including private fields, for the edit screens. */
    public function own(Profile $p): array
    {
        $p->loadMissing(['contact', 'addresses', 'educations', 'familyMembers', 'answers.question', 'preference', 'prefReligions:id', 'prefEducationLevels:id', 'prefLocations:id', 'photos.media', 'pendingRevision', 'verifications']);

        return [
            'id' => $p->id,
            'code' => $p->profile_code,
            'status' => $p->status->value,
            'rejection_reason' => $p->rejection_reason,
            'completeness_percent' => $p->completeness_percent,
            'photo_visibility' => $p->photo_visibility,
            'basic' => $p->only(['display_name', 'created_for', 'height_cm', 'weight_kg', 'blood_group', 'religion_id', 'caste_id', 'children_count', 'occupation_id', 'occupation_detail', 'income_range_id', 'family_type', 'family_economic_status', 'about'])
                + ['gender' => $p->gender->value, 'birth_date' => $p->birth_date->toDateString(), 'marital_status' => $p->marital_status->value],
            'addresses' => $p->addresses->keyBy('type')->map->only(['country_id', 'location_id', 'address_line', 'residency_status']),
            'educations' => $p->educations->map->only(['education_level_id', 'subject', 'institution', 'passing_year', 'result'])->values(),
            'family' => $p->familyMembers->map->only(['relation', 'occupation_id', 'occupation_detail', 'is_alive', 'marital_status', 'note'])->values(),
            'answers' => $p->answers->mapWithKeys(fn ($a) => [$a->question->key => $a->question->type === 'multiselect' ? json_decode($a->value, true) : $a->value]),
            'preference' => ($p->preference?->only(['age_min', 'age_max', 'height_min_cm', 'height_max_cm', 'note']) ?? []) + [
                'religion_ids' => $p->prefReligions->pluck('id'),
                'education_level_ids' => $p->prefEducationLevels->pluck('id'),
                'location_ids' => $p->prefLocations->pluck('id'),
                'marital_statuses' => DB::table('mat_pref_marital_statuses')->where('profile_id', $p->id)->pluck('marital_status'),
            ],
            'contact' => $p->contact ? ['phone' => $p->contact->phone, 'email' => $p->contact->email, 'guardian_name' => $p->contact->guardian_name, 'guardian_relation' => $p->contact->guardian_relation, 'guardian_phone' => $p->contact->guardian_phone, 'show_guardian_instead' => $p->contact->show_guardian_instead] : null,
            'photos' => $p->photos->map(fn (ProfilePhoto $ph) => ['id' => $ph->id, 'url' => $ph->media?->publicUrl(), 'is_primary' => $ph->is_primary, 'status' => $ph->status, 'rejection_reason' => $ph->rejection_reason])->values(),
            'pending_revision' => $p->pendingRevision ? ['sections' => array_keys($p->pendingRevision->changes), 'submitted_at' => $p->pendingRevision->updated_at?->toIso8601String()] : null,
            'verification' => $p->verifications->first() ? ['status' => $p->verifications->first()->status, 'note' => $p->verifications->first()->note] : null,
            'is_verified' => (bool) $p->verified_at,
            'view_as_others' => $this->detail($p, null),
        ];
    }

    private function lookup($model): ?array
    {
        return $model ? ['id' => $model->id, 'name' => $model->name, 'bn_name' => $model->bn_name ?? null] : null;
    }

    /** Guests see initials only, e.g. "R. A." */
    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/u', trim($name)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)).'.')->implode(' ');
    }
}
