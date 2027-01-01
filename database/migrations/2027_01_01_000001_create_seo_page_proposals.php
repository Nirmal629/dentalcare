<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_page_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('page_key', 40);
            $table->string('meta_title', 160);
            $table->string('meta_description', 300);
            $table->string('public_heading', 180);
            $table->text('public_intro');
            $table->text('rationale')->nullable();
            $table->text('review_note')->nullable();
            $table->text('outcome_evidence')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('outcome_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('outcome_recorded_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'page_key', 'status', 'published_at'], 'seo_proposal_public_idx');
            $table->index(['organization_id', 'status', 'updated_at'], 'seo_proposal_queue_idx');
        });
        DB::table('permissions')->updateOrInsert(['key' => 'seo.propose'], ['description' => 'Create and submit public website SEO proposals']);
        $permissionId = DB::table('permissions')->where('key', 'seo.propose')->value('id');
        foreach (DB::table('roles')->whereIn('key', ['super-admin', 'seo-executive'])->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_page_proposals');
        $permissionId = DB::table('permissions')->where('key', 'seo.propose')->value('id');
        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
