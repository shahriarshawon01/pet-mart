<?php

namespace App\Modules\Matrimony\Services;

use App\Modules\Matrimony\Enums\MaritalStatus;
use App\Rules\BdMobile;
use Illuminate\Validation\Rule;

/** Validation rules for each profile section. Shared by the member API and the admin "edit on behalf" API. */
class ProfileRules
{
    public const SECTIONS = ['basic', 'addresses', 'educations', 'family', 'answers', 'preference', 'contact'];

    /** Sections that change what other members see: edits to an active profile go to review first. */
    public const REVIEWED = ['basic', 'addresses', 'educations', 'family', 'answers'];

    public static function for(string $section, bool $creating = false): array
    {
        $lookup = fn (string $table) => Rule::exists($table, 'id')->where('is_active', true);

        return match ($section) {
            'basic' => [
                'display_name' => ['required', 'string', 'min:2', 'max:100'],
                'created_for' => ['required', Rule::in(['self', 'son', 'daughter', 'brother', 'sister', 'relative', 'friend'])],
                // Required when creating; later it may be corrected (a member's change on a live biodata goes to review).
                'gender' => [$creating ? 'required' : 'sometimes', Rule::in(['male', 'female'])],
                // Bangladesh legal minimum marriage age: 18 for women, 21 for men (checked in ProfileService).
                'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:'.now()->subYears(80)->toDateString()],
                'height_cm' => ['nullable', 'integer', 'between:120,230'],
                'weight_kg' => ['nullable', 'integer', 'between:30,200'],
                'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
                'religion_id' => ['required', 'integer', $lookup('mat_religions')],
                'caste_id' => ['nullable', 'integer', $lookup('mat_castes')],
                'marital_status' => ['required', Rule::in(MaritalStatus::values())],
                'children_count' => ['nullable', 'integer', 'between:0,10'],
                'occupation_id' => ['nullable', 'integer', $lookup('mat_occupations')],
                'occupation_detail' => ['nullable', 'string', 'max:150'],
                'income_range_id' => ['nullable', 'integer', $lookup('mat_income_ranges')],
                'family_type' => ['nullable', Rule::in(['nuclear', 'joint'])],
                'family_economic_status' => ['nullable', Rule::in(['lower', 'lower_middle', 'middle', 'upper_middle', 'upper'])],
                'about' => ['nullable', 'string', 'max:2000'],
            ],
            'addresses' => [
                'present' => ['required', 'array'],
                'permanent' => ['nullable', 'array'],
                '*.country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('status', true)],
                '*.location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('status', true)],
                '*.address_line' => ['nullable', 'string', 'max:255'],
                '*.residency_status' => ['nullable', Rule::in(['citizen', 'permanent_resident', 'work_permit', 'student_visa', 'other'])],
            ],
            'educations' => [
                'items' => ['present', 'array', 'max:6'],
                'items.*.education_level_id' => ['required', 'integer', $lookup('mat_education_levels')],
                'items.*.subject' => ['nullable', 'string', 'max:120'],
                'items.*.institution' => ['nullable', 'string', 'max:150'],
                'items.*.passing_year' => ['nullable', 'integer', 'between:1960,'.(now()->year + 6)],
                'items.*.result' => ['nullable', 'string', 'max:30'],
            ],
            'family' => [
                'items' => ['present', 'array', 'max:15'],
                'items.*.relation' => ['required', Rule::in(['father', 'mother', 'brother', 'sister', 'other'])],
                'items.*.occupation_id' => ['nullable', 'integer', $lookup('mat_occupations')],
                'items.*.occupation_detail' => ['nullable', 'string', 'max:150'],
                'items.*.is_alive' => ['nullable', 'boolean'],
                'items.*.marital_status' => ['nullable', Rule::in(['never_married', 'married', 'divorced', 'widowed'])],
                'items.*.note' => ['nullable', 'string', 'max:255'],
            ],
            'answers' => [
                'answers' => ['present', 'array', 'max:50'],
                'answers.*' => ['nullable'],
            ],
            'preference' => [
                'age_min' => ['nullable', 'integer', 'between:18,80'],
                'age_max' => ['nullable', 'integer', 'between:18,80', 'gte:age_min'],
                'height_min_cm' => ['nullable', 'integer', 'between:120,230'],
                'height_max_cm' => ['nullable', 'integer', 'between:120,230', 'gte:height_min_cm'],
                'note' => ['nullable', 'string', 'max:1000'],
                'religion_ids' => ['nullable', 'array', 'max:10'],
                'religion_ids.*' => ['integer', $lookup('mat_religions')],
                'marital_statuses' => ['nullable', 'array'],
                'marital_statuses.*' => [Rule::in(MaritalStatus::values())],
                'education_level_ids' => ['nullable', 'array', 'max:10'],
                'education_level_ids.*' => ['integer', $lookup('mat_education_levels')],
                'location_ids' => ['nullable', 'array', 'max:20'],
                'location_ids.*' => ['integer', Rule::exists('locations', 'id')],
            ],
            'contact' => [
                'phone' => ['required', 'string', new BdMobile],
                'email' => ['nullable', 'email', 'max:150'],
                'guardian_name' => ['nullable', 'string', 'max:100'],
                'guardian_relation' => ['nullable', 'string', 'max:30'],
                'guardian_phone' => ['nullable', 'required_if:show_guardian_instead,true', 'string', new BdMobile],
                'show_guardian_instead' => ['nullable', 'boolean'],
            ],
        };
    }
}
