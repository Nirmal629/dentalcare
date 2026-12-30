<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'editorial.view' => 'View editorial articles',
        'editorial.draft' => 'Create and edit own editorial drafts',
        'editorial.review' => 'Review, approve and publish editorial articles',
    ];

    public function up(): void
    {
        Schema::create('editorial_articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('title', 160);
            $table->string('slug', 190);
            $table->string('summary', 400);
            $table->longText('body');
            $table->string('status', 24)->default('draft');
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'slug'], 'editorial_article_org_slug_uq');
            $table->index(['organization_id', 'clinic_id', 'status', 'updated_at'], 'editorial_article_queue_idx');
            $table->foreign(['organization_id', 'clinic_id'], 'editorial_article_clinic_fk')
                ->references(['organization_id', 'id'])->on('clinics')->restrictOnDelete();
            $table->foreign(['organization_id', 'created_by'], 'editorial_article_author_fk')
                ->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
            $table->foreign(['organization_id', 'approved_by'], 'editorial_article_reviewer_fk')
                ->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
        });

        foreach (self::PERMISSIONS as $key => $description) {
            DB::table('permissions')->insertOrIgnore([
                'key' => $key,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionIds = DB::table('permissions')->whereIn('key', array_keys(self::PERMISSIONS))->pluck('id', 'key');
        foreach (DB::table('roles')->whereIn('key', ['super-admin', 'doctor'])->get(['id', 'key']) as $role) {
            $grants = $role->key === 'doctor' ? ['editorial.view', 'editorial.draft'] : array_keys(self::PERMISSIONS);
            foreach ($grants as $grant) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionIds[$grant],
                    'role_id' => $role->id,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('key', array_keys(self::PERMISSIONS))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('key', array_keys(self::PERMISSIONS))->delete();
        Schema::dropIfExists('editorial_articles');
    }
};
