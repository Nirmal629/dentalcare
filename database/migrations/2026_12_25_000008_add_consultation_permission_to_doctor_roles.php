<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(['key' => 'consultations.manage'], ['description' => 'Create and update consultation records']);
        $permissionId = DB::table('permissions')->where('key', 'consultations.manage')->value('id');
        $doctorRoleIds = DB::table('roles')->where('key', 'doctor')->pluck('id');
        foreach ($doctorRoleIds as $roleId) {
            DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('key', 'consultations.manage')->value('id');
        if ($permissionId) DB::table('permission_role')->where('permission_id', $permissionId)->delete();
        DB::table('permissions')->where('key', 'consultations.manage')->delete();
    }
};
