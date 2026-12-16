<?php

namespace App\Models;

use App\Core\Sites\Site;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'phone_verified_at',
        'otp_code',
        'otp_expires_at',
        'password',
        'role_id',
        'type',
        'image',
        'bio',
        'address',
        'location_id',
        'referral_code',
        'is_verified',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'status' => 'boolean',
        'phone_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function sentInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'sender_id');
    }

    public function receivedInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'receiver_id');
    }

    public function isAdmin(): bool
    {
        return (int) $this->type === 1;
    }

    public function isSeller(): bool
    {
        return (int) $this->type === 2;
    }

    public function isBuyer(): bool
    {
        return (int) $this->type === 3;
    }

    /** Sites this user has joined (site_user), with per-site status (active/banned). */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'site_user')
            ->withPivot(['status', 'banned_reason', 'joined_at'])
            ->withTimestamps();
    }

    /** Adds the user to a site once; existing membership (and any ban) is left as it is. */
    public function joinSite(Site $site): void
    {
        if (! $this->sites()->where('sites.id', $site->id)->exists()) {
            $this->sites()->attach($site->id, ['status' => 'active', 'joined_at' => now()]);
        }
    }

    public function isBannedOn(Site $site): bool
    {
        return $this->sites()->where('sites.id', $site->id)->wherePivot('status', 'banned')->exists();
    }

    /** Admin with the Super Admin role: allowed everything, including role and permission changes. */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && (int) $this->role_id === Role::SUPER_ADMIN_ID;
    }

    /**
     * Permission names (module_action, e.g. "moderation_approve") granted to this admin's role.
     * Empty when the user is not an admin, has no role, or the role is switched off.
     */
    public function permissionNames(): array
    {
        if (! $this->isAdmin() || ! $this->role_id || ! Role::whereKey($this->role_id)->where('status', 1)->exists()) {
            return [];
        }

        return Permission::whereIn('id', RolePermission::where('role_id', $this->role_id)->select('permission_id'))
            ->pluck('name')
            ->all();
    }

    /** True when the admin has any of the given permissions. Super Admin always passes. */
    public function hasPermission(string ...$names): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return array_intersect($names, $this->permissionNames()) !== [];
    }
}
