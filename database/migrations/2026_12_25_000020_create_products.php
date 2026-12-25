<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('sku', 40);
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_paise');
            $table->boolean('is_available')->default(false);
            $table->timestamps();
            $table->unique(['organization_id', 'sku']);
            $table->index(['organization_id', 'is_available', 'name']);
        });
        foreach (['products.view' => 'View product catalogue', 'products.manage' => 'Manage product catalogue'] as $key => $description) {
            DB::table('permissions')->updateOrInsert(['key' => $key], ['description' => $description]);
            $permission = DB::table('permissions')->where('key', $key)->value('id');
            foreach (DB::table('roles')->where('key', 'super-admin')->pluck('id') as $role) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        $ids = DB::table('permissions')->whereIn('key', ['products.view', 'products.manage'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
