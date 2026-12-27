@extends('dashboard.layout')
@section('title', 'Reviews CMS')
@section('heading', 'Reviews and testimonials')
@section('content')
<section class="dashboard-card admin-section">
    <h2>Visitor review moderation</h2>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    <p>New visitor reviews stay private until you approve and publish them. Website-wide submissions are managed by organization-wide administrators.</p>
    @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <div class="audit-table-wrap">
        <table class="audit-table admin-table">
            <thead><tr><th>Reviewer</th><th>Rating</th><th>Review</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($reviews as $review)
                <tr>
                    <td>{{ $review->display_name }}<br><small>{{ $review->created_at->format('d M Y') }} · {{ $review->source_label }}</small></td>
                    <td>{{ $review->rating }}/5</td>
                    <td class="visitor-review-text">{{ $review->review_text }}</td>
                    <td>{{ ucfirst($review->moderation_status) }} / {{ ucfirst($review->publication_status) }}</td>
                    <td>
                        @foreach (['Approve and publish' => ['approved', 'published'], 'Hide' => ['approved', 'draft'], 'Reject' => ['rejected', 'archived']] as $label => $states)
                            <form method="post" action="{{ route('organization.reviews.moderate', [$organization->slug, $review->id]) }}">
                                @csrf @method('put')
                                <input type="hidden" name="moderation_status" value="{{ $states[0] }}">
                                <input type="hidden" name="publication_status" value="{{ $states[1] }}">
                                <button class="button button-small" type="submit" aria-label="{{ $label }} review by {{ $review->display_name }}">{{ $label }}</button>
                            </form>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No reviews yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $reviews->links() }}
</section>
@endsection
