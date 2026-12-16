<?php

namespace App\Modules\Matrimony\Models;

use App\Models\Location;
use App\Models\User;
use App\Modules\Matrimony\Enums\Gender;
use App\Modules\Matrimony\Enums\MaritalStatus;
use App\Modules\Matrimony\Enums\ProfileStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A matrimony biodata. One per user. Contact details are in ProfileContact (encrypted, never eager-loaded for lists).
 */
class Profile extends Model
{
    use SoftDeletes;

    protected $table = 'mat_profiles';

    protected $fillable = [
        'user_id', 'created_for', 'created_via', 'managed_by', 'display_name', 'gender', 'birth_date', 'height_cm', 'weight_kg',
        'blood_group', 'religion_id', 'caste_id', 'marital_status', 'children_count', 'occupation_id', 'occupation_detail',
        'income_range_id', 'family_type', 'family_economic_status', 'about', 'photo_visibility', 'status', 'rejection_reason',
        'submitted_at', 'approved_by', 'approved_at', 'verified_at', 'completeness_percent', 'last_active_at',
    ];

    protected $casts = [
        'gender' => Gender::class,
        'marital_status' => MaritalStatus::class,
        'status' => ProfileStatus::class,
        'birth_date' => 'date',
        'height_cm' => 'integer',
        'weight_kg' => 'integer',
        'children_count' => 'integer',
        'completeness_percent' => 'integer',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'verified_at' => 'datetime',
        'last_active_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $profile) {
            $profile->profile_code ??= static::newCode();
        });
    }

    /** Public, non-guessable-enough id like MB-482913 (not the database id). */
    public static function newCode(): string
    {
        do {
            $code = 'MB-'.random_int(100000, 999999);
        } while (static::withTrashed()->where('profile_code', $code)->exists());

        return $code;
    }

    /* ---------- scopes ---------- */

    public function scopeSearchable(Builder $query): Builder
    {
        return $query->where('status', ProfileStatus::Active->value);
    }

    /** Hides profiles that blocked the viewer or that the viewer blocked, and the viewer's own profile. */
    public function scopeVisibleTo(Builder $query, self $viewer): Builder
    {
        return $query->whereKeyNot($viewer->id)
            ->whereNotIn('id', Block::where('profile_id', $viewer->id)->select('target_profile_id'))
            ->whereNotIn('id', Block::where('target_profile_id', $viewer->id)->select('profile_id'));
    }

    public function scopeAgeBetween(Builder $query, ?int $min, ?int $max): Builder
    {
        return $query
            ->when($min, fn ($q) => $q->where('birth_date', '<=', now()->subYears($min)->toDateString()))
            ->when($max, fn ($q) => $q->where('birth_date', '>', now()->subYears($max + 1)->toDateString()));
    }

    /* ---------- helpers ---------- */

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === (int) $user->id;
    }

    public function hasBlockBetween(self $other): bool
    {
        return Block::where(fn ($q) => $q->where('profile_id', $this->id)->where('target_profile_id', $other->id))
            ->orWhere(fn ($q) => $q->where('profile_id', $other->id)->where('target_profile_id', $this->id))
            ->exists();
    }

    /* ---------- relations ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function contact(): HasOne
    {
        return $this->hasOne(ProfileContact::class, 'profile_id');
    }

    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class);
    }

    public function caste(): BelongsTo
    {
        return $this->belongsTo(Caste::class);
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class);
    }

    public function incomeRange(): BelongsTo
    {
        return $this->belongsTo(IncomeRange::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(ProfileAddress::class, 'profile_id');
    }

    public function presentAddress(): HasOne
    {
        return $this->hasOne(ProfileAddress::class, 'profile_id')->where('type', 'present');
    }

    public function permanentAddress(): HasOne
    {
        return $this->hasOne(ProfileAddress::class, 'profile_id')->where('type', 'permanent');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(ProfileEducation::class, 'profile_id')->orderBy('sort_order');
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(FamilyMember::class, 'profile_id')->orderBy('sort_order');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ProfileAnswer::class, 'profile_id');
    }

    public function preference(): HasOne
    {
        return $this->hasOne(PartnerPreference::class, 'profile_id');
    }

    public function prefReligions(): BelongsToMany
    {
        return $this->belongsToMany(Religion::class, 'mat_pref_religions', 'profile_id', 'religion_id');
    }

    public function prefEducationLevels(): BelongsToMany
    {
        return $this->belongsToMany(EducationLevel::class, 'mat_pref_education_levels', 'profile_id', 'education_level_id');
    }

    public function prefLocations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'mat_pref_locations', 'profile_id', 'location_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProfilePhoto::class, 'profile_id')->orderBy('sort_order');
    }

    public function approvedPhotos(): HasMany
    {
        return $this->photos()->where('status', 'approved');
    }

    public function primaryPhoto(): HasOne
    {
        return $this->hasOne(ProfilePhoto::class, 'profile_id')->where('status', 'approved')->where('is_primary', true);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class, 'profile_id')->latest();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProfileRevision::class, 'profile_id')->latest();
    }

    public function pendingRevision(): HasOne
    {
        return $this->hasOne(ProfileRevision::class, 'profile_id')->where('status', 'pending')->latestOfMany();
    }
}
