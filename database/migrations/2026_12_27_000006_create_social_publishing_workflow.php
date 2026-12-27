<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 120);
            $table->string('slug', 160);
            $table->text('caption');
            $table->string('accessibility_description', 240);
            $table->string('video_path', 500);
            $table->string('video_mime_type', 100);
            $table->string('status', 24)->default('draft');
            $table->timestamp('consent_confirmed_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'slug'], 'social_posts_org_slug_unique');
            $table->unique(['organization_id', 'id'], 'social_posts_org_id_unique');
            $table->index(['organization_id', 'clinic_id', 'status'], 'social_posts_clinic_status');
            $table->foreign(['organization_id', 'clinic_id'], 'social_posts_clinic_fk')
                ->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
        });

        Schema::create('social_publication_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id');
            $table->foreignId('social_post_id');
            $table->string('target', 16);
            $table->string('status', 24)->default('pending');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->boolean('is_simulated')->default(false);
            $table->string('execution_reference', 100)->nullable();
            $table->string('destination_url', 500)->nullable();
            $table->string('published_path', 500)->nullable();
            $table->string('error_summary', 500)->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['social_post_id', 'target'], 'social_post_target_unique');
            $table->index(['organization_id', 'clinic_id', 'status'], 'social_target_clinic_status');
            $table->foreign(['organization_id', 'clinic_id'], 'social_target_clinic_fk')
                ->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
            $table->foreign(['organization_id', 'social_post_id'], 'social_target_post_fk')
                ->references(['organization_id', 'id'])->on('social_posts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_publication_targets');
        Schema::dropIfExists('social_posts');
    }
};
