<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

    public static function forWebsite(string $host): ?self
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            $database = $connection->getDatabaseName();
            if ($database !== ':memory:' && ! is_file($database)) {
                return null;
            }
        }
        if (! Schema::hasTable('organizations')) {
            return null;
        }

        $tenants = static::all(['id', 'settings', 'status', 'slug']);
        $matches = $tenants->filter(fn ($tenant) => in_array($host, $tenant->settings['website_domains'] ?? [], true));
        if ($matches->isEmpty() && $tenants->count() === 1 && empty($tenants->first()->settings['website_domains'])) {
            $matches = $tenants;
        }

        return $matches->count() === 1 && $matches->first()->status === 'active' ? $matches->first() : null;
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

