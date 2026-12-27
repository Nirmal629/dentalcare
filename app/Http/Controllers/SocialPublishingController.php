<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\SocialPost;
use App\Services\SocialPublishingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SocialPublishingController extends Controller
{
    public function __construct(private SocialPublishingService $publishing) {}

    public function index(Request $request, Organization $organization)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $clinics = $organization->clinics()->where('status', 'active')
            ->when($membership->clinic_id, fn ($query) => $query->whereKey($membership->clinic_id))
            ->orderBy('name')
            ->get();
        $posts = SocialPost::query()
            ->where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->with(['clinic', 'creator', 'approver', 'targets'])
            ->latest('id')
            ->paginate(20);

        return view('organization.publishing', compact('organization', 'clinics', 'posts'));
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'clinic_id' => 'required|integer',
            'title' => 'required|string|max:120',
            'caption' => 'required|string|max:2000',
            'accessibility_description' => 'required|string|max:240',
            'video' => 'required|file|mimetypes:video/mp4,video/webm|max:51200',
            'rights_confirmed' => 'accepted',
        ]);
        $clinic = $this->clinicForMember($request, $organization, (int) $data['clinic_id']);
        $this->publishing->createDraft(
            $organization,
            $clinic,
            $request->user(),
            $data['title'],
            $data['caption'],
            $data['accessibility_description'],
            $data['video'],
        );

        return to_route('organization.publishing.index', $organization->slug)
            ->with('status', 'Draft saved securely. Submit it for content approval before publishing.');
    }

    public function video(Request $request, Organization $organization, int $post)
    {
        $socialPost = $this->scopedPost($request, $organization, $post);
        $stream = Storage::disk('local')->readStream($socialPost->video_path);
        abort_unless(is_resource($stream), 404);
        $extension = $socialPost->video_mime_type === 'video/webm' ? 'webm' : 'mp4';

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $socialPost->video_mime_type,
            'Content-Disposition' => 'inline; filename="clinic-reel.'.$extension.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function submit(Request $request, Organization $organization, int $post)
    {
        $socialPost = $this->scopedPost($request, $organization, $post);
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($socialPost->clinic_id);
        $this->publishing->submitForApproval($organization, $clinic, $socialPost->id, $request->user());

        return to_route('organization.publishing.index', $organization->slug)
            ->with('status', 'Reel submitted for approval.');
    }

    public function approve(Request $request, Organization $organization, int $post)
    {
        $socialPost = $this->scopedPost($request, $organization, $post);
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($socialPost->clinic_id);
        $this->publishing->approve($organization, $clinic, $socialPost->id, $request->user());

        return to_route('organization.publishing.index', $organization->slug)
            ->with('status', 'Reel approved. You can now publish to configured targets.');
    }

    public function publish(Request $request, Organization $organization, int $post)
    {
        $socialPost = $this->scopedPost($request, $organization, $post);
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($socialPost->clinic_id);
        $this->publishing->publishApproved($organization, $clinic, $socialPost->id, $request->user());

        return to_route('organization.publishing.index', $organization->slug)
            ->with('status', 'Publishing outcomes were recorded. YouTube and Instagram are simulation-only when enabled; no external posts are made.');
    }

    public function retry(Request $request, Organization $organization, int $post, string $target)
    {
        $socialPost = $this->scopedPost($request, $organization, $post);
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($socialPost->clinic_id);
        $this->publishing->retryTarget($organization, $clinic, $socialPost->id, $target, $request->user());
        $targetLabel = match ($target) {
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            default => 'Website',
        };

        return to_route('organization.publishing.index', $organization->slug)
            ->with('status', $targetLabel.' target retry recorded.');
    }

    private function scopedPost(Request $request, Organization $organization, int $postId): SocialPost
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;

        return SocialPost::query()
            ->where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->findOrFail($postId);
    }

    private function clinicForMember(Request $request, Organization $organization, int $clinicId): Clinic
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === $clinicId, 404);

        return $organization->clinics()
            ->where('status', 'active')
            ->findOrFail($clinicId);
    }
}
