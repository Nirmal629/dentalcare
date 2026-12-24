<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = ['name', 'slug', 'status', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function clinics(): HasMany
    {
        return $this->hasMany(Clinic::class);
    }

    public function leadTeam(int $clinic): BelongsToMany
    {
        return $this->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
            ->where('roles.organization_id', $this->id)->wherePivot('is_active', true)
            ->whereIn('roles.key', ['super-admin', 'lead-executive'])
            ->where(fn ($q) => $q->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $clinic))
            ->whereIn('roles.id', Role::whereHas('permissions', fn ($q) => $q->where('permissions.key', 'leads.view'))
                ->whereHas('permissions', fn ($q) => $q->where('permissions.key', 'leads.manage'))->select('roles.id'));
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['role_id', 'clinic_id', 'is_active'])->withTimestamps();
    }
}
