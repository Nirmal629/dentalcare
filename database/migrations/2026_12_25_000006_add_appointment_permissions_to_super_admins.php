<?php

use App\Models\Organization;
use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate(['key' => 'appointments.checkin'], ['description' => 'Check in patients at the clinic']);
        foreach (Organization::with('users')->get() as $organization) {
            $roleIds = DB::table('roles')->where('organization_id', $organization->id)->where('key', 'super-admin')->pluck('id');
            foreach ($roleIds as $roleId) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permission->id, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        // Keep permission grants intact if role configuration changed after migration.
    }
};
