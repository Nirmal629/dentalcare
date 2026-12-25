<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(['key' => 'payments.export'], ['description' => 'Export organization payment receipts']);
        $permission = DB::table('permissions')->where('key', 'payments.export')->value('id');
        foreach (DB::table('roles')->whereIn('key', ['super-admin', 'chartered-accountant'])->pluck('id') as $role) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $permission, 'role_id' => $role]);
        }
    }

    public function down(): void
    {
        $permission = DB::table('permissions')->where('key', 'payments.export')->value('id');
        if ($permission) DB::table('permission_role')->where('permission_id', $permission)->delete();
        DB::table('permissions')->where('key', 'payments.export')->delete();
    }
};
