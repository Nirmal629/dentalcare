<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)->withPivot(['role_id', 'clinic_id', 'is_active'])->withTimestamps();
    }

    public function activeOrganizations()
    {
        return $this->organizations()->wherePivot('is_active', true)->where('organizations.status', 'active');
    }

    public function hasActiveMembershipIn(int $organizationId): bool
    {
        return $this->activeOrganizations()->where('organizations.id', $organizationId)->exists();
    }

    public function isOrganizationSuperAdmin(int $organizationId): bool
    {
        $membership = $this->activeOrganizations()->where('organizations.id', $organizationId)->first();

        return $membership !== null && Role::query()->whereKey($membership->pivot->role_id)->where('key', 'super-admin')->where('organization_id', $organizationId)->exists();
    }

    public function hasPermissionInOrganization(string $permission, int $organizationId): bool
    {
        $membership = $this->activeOrganizations()->where('organizations.id', $organizationId)->first();

        return $membership !== null && Role::query()
            ->whereKey($membership->pivot->role_id)
            ->where('organization_id', $organizationId)
            ->where('key', '<>', 'patient')
            ->whereHas('permissions', fn ($query) => $query->where('key', $permission))
            ->exists();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token', 'mfa_secret', 'mfa_recovery', 'mfa_step',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_secret' => 'encrypted',
            'mfa_recovery' => 'array',
            'must_change_password' => 'boolean',
        ];
    }
}
