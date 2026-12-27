@extends('dashboard.layout')
@section('title', 'Video publishing')
@section('heading', 'Video publishing')
@section('intro', $organization->name)
@section('content')
<section class="dashboard-card admin-section">
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div role="alert"><p>{{ $errors->first() }}</p></div>
    @endif

    <div class="dashboard-card-heading">
        <div>
            <p class="eyebrow">REQ-029 / REQ-030</p>
            <h2>Create a reel draft</h2>
        </div>
    </div>
    <p>Upload a short video, confirm publication rights, and submit it for approval. The website destination publishes locally after approval. YouTube and Instagram are simulation-only; no external post will be created.</p>

    <form method="post" enctype="multipart/form-data" action="{{ route('organization.publishing.store', $organization->slug) }}" class="cms-form-grid">
        @csrf
        <label>Clinic
            <select name="clinic_id" required>
                <option value="">Choose a clinic</option>
                @foreach ($clinics as $clinic)
                    <option value="{{ $clinic->id }}" @selected(old('clinic_id') == $clinic->id)>{{ $clinic->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Reel title
            <input type="text" name="title" maxlength="120" value="{{ old('title') }}" required>
        </label>
        <label>Caption
            <textarea name="caption" maxlength="2000" rows="4" required>{{ old('caption') }}</textarea>
        </label>
        <label>Accessibility description
            <input type="text" name="accessibility_description" maxlength="240" value="{{ old('accessibility_description') }}" required>
        </label>
        <label>Video file (MP4 or WebM, up to 50 MB)
            <input type="file" name="video" accept="video/mp4,video/webm" required>
        </label>
        <label class="cms-check-row">
            <input type="checkbox" name="rights_confirmed" value="1" required @checked(old('rights_confirmed'))>
            I confirm this video is authorized for public website and social-media use, and any people shown have given appropriate consent.
        </label>
        <button class="button button-primary" type="submit">Save draft</button>
    </form>
</section>

<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Reels and target outcomes</h2></div>
    @forelse ($posts as $post)
        <article class="dashboard-request-row">
            <div class="request-patient">
                <strong>{{ $post->title }}</strong>
                <span>{{ $post->clinic->name }} · {{ ucwords(str_replace('_', ' ', $post->status)) }} · Created by {{ $post->creator->name }}</span>
                @if ($post->approver)
                    <span>Approved by {{ $post->approver->name }}</span>
                @endif
                <p>{{ $post->caption }}</p>
                <a href="{{ route('organization.publishing.video', [$organization->slug, $post->id]) }}">Review private video</a>
            </div>
            <div class="request-status">
                @forelse ($post->targets as $target)
                    <p>
                        {{ $target->target === 'youtube' ? 'YouTube' : ucfirst($target->target) }}: {{ ucwords(str_replace('_', ' ', $target->status)) }}
                        @if ($target->is_simulated) · simulation only; no external request @endif
                        @if ($target->error_summary) · {{ $target->error_summary }} @endif
                    </p>
                    @if ($post->approved_at && in_array($target->status, ['pending', 'failed', 'disabled'], true))
                        <form method="post" action="{{ route('organization.publishing.retry', [$organization->slug, $post->id, $target->target]) }}">
                            @csrf
                            <button class="button button-small" type="submit">Retry {{ $target->target === 'youtube' ? 'YouTube' : ucfirst($target->target) }}</button>
                        </form>
                    @endif
                @empty
                    <p>No publication targets have been processed.</p>
                @endforelse
            </div>
            <div class="request-actions">
                @if ($post->status === 'draft')
                    <form method="post" action="{{ route('organization.publishing.submit', [$organization->slug, $post->id]) }}">@csrf<button class="button button-small" type="submit">Submit for approval</button></form>
                @elseif ($post->status === 'pending_approval')
                    @if ($post->created_by !== auth()->id())
                        <form method="post" action="{{ route('organization.publishing.approve', [$organization->slug, $post->id]) }}">@csrf<button class="button button-small" type="submit">Approve reel</button></form>
                    @else
                        <span>Awaiting a different authorized reviewer.</span>
                    @endif
                @elseif ($post->status === 'approved')
                    <form method="post" action="{{ route('organization.publishing.publish', [$organization->slug, $post->id]) }}">@csrf<button class="button button-small" type="submit">Publish approved reel</button></form>
                @endif
                @if ($post->websiteTarget)
                    <a href="{{ $post->websiteTarget->destination_url }}">View website post</a>
                @endif
            </div>
        </article>
    @empty
        <p>No video drafts yet.</p>
    @endforelse
    {{ $posts->links() }}
</section>
@endsection
