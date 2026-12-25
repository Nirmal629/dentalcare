@extends('dashboard.layout')
@section('title','Reviews CMS')
@section('heading','Reviews and testimonials')
@section('content')
<section class="dashboard-card admin-section"><h2>Review moderation</h2><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Reviewer</th><th>Rating</th><th>Review</th><th>Moderation</th><th>Publication</th><th>Action</th></tr></thead><tbody>@forelse($reviews as $review)<tr><td>{{ $review->display_name }}</td><td>{{ $review->rating }}/5</td><td>{{ $review->review_text }}</td><td>{{ ucfirst($review->moderation_status) }}</td><td>{{ ucfirst($review->publication_status) }}</td><td><form method="post" action="{{ route('organization.reviews.moderate',[$organization->slug,$review->id]) }}">@csrf @method('put')<input type="hidden" name="moderation_status" value="approved"><input type="hidden" name="publication_status" value="published"><button class="button button-small">Publish</button></form></td></tr>@empty<tr><td colspan="6">No reviews yet.</td></tr>@endforelse</tbody></table></div>{{ $reviews->links() }}</section>
@endsection
