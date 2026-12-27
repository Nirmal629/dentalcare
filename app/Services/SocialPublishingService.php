<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\SocialPost;
use App\Models\SocialPublicationTarget;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SocialPublishingService
{
    private const TARGETS = ['youtube', 'instagram', 'website'];

    public function __construct(private IntegrationManager $integrations) {}

    public function createDraft(
        Organization $organization,
        Clinic $clinic,
        User $actor,
        string $title,
        string $caption,
        string $accessibilityDescription,
        UploadedFile $video,
    ): SocialPost {
        abort_unless($clinic->organization_id === $organization->id, 404);

        $videoPath = Storage::disk('local')->putFile('social-reels/drafts', $video);
        abort_unless(is_string($videoPath), 500, 'The video could not be stored securely.');

        return DB::transaction(function () use (
            $organization,
            $clinic,
            $actor,
            $title,
            $caption,
            $accessibilityDescription,
            $video,
            $videoPath,
        ): SocialPost {
            $post = SocialPost::create([
                'organization_id' => $organization->id,
                'clinic_id' => $clinic->id,
                'created_by' => $actor->id,
                'title' => $title,
                'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
                'caption' => $caption,
                'accessibility_description' => $accessibilityDescription,
                'video_path' => $videoPath,
                'video_mime_type' => $video->getMimeType(),
                'status' => 'draft',
                'consent_confirmed_at' => now(),
            ]);

            $this->audit($post, $actor, 'social_post.created', ['clinic_id' => $clinic->id]);

            return $post;
        }, 3);
    }

    public function submitForApproval(Organization $organization, Clinic $clinic, int $postId, User $actor): SocialPost
    {
        return DB::transaction(function () use ($organization, $clinic, $postId, $actor): SocialPost {
            $post = $this->lockPost($organization, $clinic, $postId);
            abort_unless($post->status === 'draft', 409);
            $post->update(['status' => 'pending_approval', 'submitted_at' => now()]);
            $this->audit($post, $actor, 'social_post.submitted');

            return $post->refresh();
        }, 3);
    }

    public function approve(Organization $organization, Clinic $clinic, int $postId, User $actor): SocialPost
    {
        return DB::transaction(function () use ($organization, $clinic, $postId, $actor): SocialPost {
            $post = $this->lockPost($organization, $clinic, $postId);
            abort_unless($post->status === 'pending_approval', 409);
            abort_if($post->created_by === $actor->id, 403, 'The draft author cannot approve their own reel.');
            $post->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);
            $this->audit($post, $actor, 'social_post.approved');

            return $post->refresh();
        }, 3);
    }

    public function publishApproved(Organization $organization, Clinic $clinic, int $postId, User $actor): SocialPost
    {
        [$post, $shouldProcess] = DB::transaction(function () use ($organization, $clinic, $postId, $actor): array {
            $post = $this->lockPost($organization, $clinic, $postId);
            abort_unless($post->approved_at !== null, 409);

            if ($post->targets()->exists()) {
                return [$post, false];
            }

            foreach (self::TARGETS as $target) {
                $post->targets()->create([
                    'organization_id' => $organization->id,
                    'clinic_id' => $clinic->id,
                    'target' => $target,
                    'status' => 'pending',
                ]);
            }

            $post->update(['status' => 'publishing']);
            $this->audit($post, $actor, 'social_post.publication_started', [
                'targets' => self::TARGETS,
                'external_targets_simulated' => true,
            ]);

            return [$post, true];
        }, 3);

        if (! $shouldProcess) {
            return $post->refresh()->load('targets');
        }

        foreach (self::TARGETS as $target) {
            $this->processTarget($organization, $clinic, $post->id, $target, $actor);
        }

        return $this->refreshPublicationStatus($organization, $clinic, $post->id, $actor);
    }

    public function retryTarget(
        Organization $organization,
        Clinic $clinic,
        int $postId,
        string $targetName,
        User $actor,
    ): SocialPost {
        abort_unless(in_array($targetName, self::TARGETS, true), 404);
        $this->processTarget($organization, $clinic, $postId, $targetName, $actor);

        return $this->refreshPublicationStatus($organization, $clinic, $postId, $actor);
    }

    private function processTarget(
        Organization $organization,
        Clinic $clinic,
        int $postId,
        string $targetName,
        User $actor,
    ): void {
        DB::transaction(function () use ($organization, $clinic, $postId, $targetName, $actor): void {
            $post = $this->lockPost($organization, $clinic, $postId);
            abort_unless($post->approved_at !== null, 409);
            $target = $post->targets()->where('target', $targetName)->lockForUpdate()->firstOrFail();
            if (in_array($target->status, ['published', 'simulated'], true)) {
                return;
            }

            if ($targetName === 'website') {
                $this->publishToWebsite($post, $target, $actor);

                return;
            }

            if (! $this->integrations->simulationEnabledFor($organization, $targetName, $clinic)) {
                $target->update([
                    'status' => 'disabled',
                    'is_simulated' => false,
                    'error_summary' => 'Simulation is disabled or a reviewed live adapter is unavailable.',
                    'attempted_at' => now(),
                    'completed_at' => now(),
                ]);
                $this->audit($post, $actor, 'social_post.target_disabled', [
                    'target' => $targetName,
                    'external_request_made' => false,
                ]);

                return;
            }

            $attempt = (int) $target->attempt_count + 1;
            $scenario = $this->integrations->simulationScenarioFor($organization, $targetName, $clinic);
            $outcome = $scenario === 'retry' ? ($attempt > 1 ? 'success' : 'failure') : $scenario;
            $execution = $this->integrations->simulateOperation(
                $organization,
                $targetName,
                $clinic,
                'publish_approved_reel',
                $outcome,
                $actor,
                request()->ip(),
                $attempt,
            );
            $target->update([
                'status' => $execution->status,
                'attempt_count' => $attempt,
                'is_simulated' => true,
                'execution_reference' => $execution->execution_reference,
                'error_summary' => $execution->error_summary,
                'attempted_at' => now(),
                'completed_at' => $execution->status === 'pending' ? null : now(),
            ]);
            $this->audit($post, $actor, 'social_post.target_processed', [
                'target' => $targetName,
                'status' => $execution->status,
                'simulated' => true,
                'external_request_made' => false,
            ]);
        }, 3);
    }

    private function publishToWebsite(SocialPost $post, SocialPublicationTarget $target, User $actor): void
    {
        $source = Storage::disk('local')->readStream($post->video_path);
        if (! is_resource($source)) {
            $target->update([
                'status' => 'failed',
                'error_summary' => 'The private source video is unavailable.',
                'attempt_count' => (int) $target->attempt_count + 1,
                'attempted_at' => now(),
                'completed_at' => now(),
            ]);
            $this->audit($post, $actor, 'social_post.target_failed', ['target' => 'website']);

            return;
        }

        $extension = $post->video_mime_type === 'video/webm' ? 'webm' : 'mp4';
        $path = 'social-reels/'.$post->organization_id.'/'.$post->clinic_id.'/'.$post->slug.'.'.$extension;
        $stored = Storage::disk('public')->writeStream($path, $source);
        fclose($source);

        if (! $stored) {
            $target->update([
                'status' => 'failed',
                'error_summary' => 'The website video could not be published.',
                'attempt_count' => (int) $target->attempt_count + 1,
                'attempted_at' => now(),
                'completed_at' => now(),
            ]);
            $this->audit($post, $actor, 'social_post.target_failed', ['target' => 'website']);

            return;
        }

        $target->update([
            'status' => 'published',
            'attempt_count' => (int) $target->attempt_count + 1,
            'is_simulated' => false,
            'published_path' => $path,
            'destination_url' => route('reels.show', $post->slug),
            'error_summary' => null,
            'attempted_at' => now(),
            'completed_at' => now(),
        ]);
        $this->audit($post, $actor, 'social_post.target_processed', [
            'target' => 'website',
            'status' => 'published',
            'simulated' => false,
        ]);
    }

    private function refreshPublicationStatus(
        Organization $organization,
        Clinic $clinic,
        int $postId,
        User $actor,
    ): SocialPost {
        return DB::transaction(function () use ($organization, $clinic, $postId, $actor): SocialPost {
            $post = $this->lockPost($organization, $clinic, $postId);
            $statuses = $post->targets()->pluck('status');
            $complete = $statuses->count() === count(self::TARGETS)
                && $statuses->every(fn (string $status) => in_array($status, ['published', 'simulated'], true));
            $hasSuccess = $statuses->contains(fn (string $status) => in_array($status, ['published', 'simulated'], true));
            $hasFailure = $statuses->contains(fn (string $status) => $status === 'failed');
            $status = $complete
                ? ($statuses->contains('simulated') ? 'published_simulated' : 'published')
                : ($hasSuccess ? 'partially_published' : ($hasFailure ? 'failed' : 'publishing'));
            $websitePublished = $post->targets()->where('target', 'website')->where('status', 'published')->exists();
            $post->update([
                'status' => $status,
                'published_at' => $websitePublished ? ($post->published_at ?? now()) : null,
            ]);
            $this->audit($post, $actor, 'social_post.status_updated', [
                'status' => $status,
                'target_count' => $statuses->count(),
            ]);

            return $post->refresh()->load('targets');
        }, 3);
    }

    private function lockPost(Organization $organization, Clinic $clinic, int $postId): SocialPost
    {
        return SocialPost::query()
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $clinic->id)
            ->lockForUpdate()
            ->findOrFail($postId);
    }

    private function audit(SocialPost $post, User $actor, string $action, array $metadata = []): void
    {
        SecurityAuditLog::create([
            'organization_id' => $post->organization_id,
            'actor_user_id' => $actor->id,
            'action' => $action,
            'subject_type' => 'SocialPost',
            'subject_id' => (string) $post->id,
            'metadata' => ['clinic_id' => $post->clinic_id] + $metadata,
            'ip_address' => request()->ip(),
        ]);
    }
}
