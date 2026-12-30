@extends('dashboard.layout')
@section('title', 'Editorial workflow')
@section('heading', 'Editorial workflow')
@section('intro', 'Doctor-authored articles stay private until a different authorized reviewer approves and publishes them.')
@section('content')
<section class="dashboard-card admin-section">
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert"><p>{{ $errors->first() }}</p></div>@endif
    @if (auth()->user()->hasPermissionInOrganization('editorial.draft', $organization->id))
        <div class="dashboard-card-heading"><h2>Write a draft</h2></div>
        <p>Use reviewed, clinic-approved information. Draft text is plain text and is never public before independent approval and publication.</p>
        <form method="post" action="{{ route('organization.editorial.store', $organization->slug) }}" class="cms-form-grid">
            @csrf
            <label>Clinic<select name="clinic_id" required><option value="">Choose a clinic</option>@foreach ($clinics as $clinic)<option value="{{ $clinic->id }}" @selected(old('clinic_id') == $clinic->id)>{{ $clinic->name }}</option>@endforeach</select></label>
            <label>Article title<input name="title" maxlength="160" value="{{ old('title') }}" required></label>
            <label>Summary<textarea name="summary" maxlength="400" rows="2" required>{{ old('summary') }}</textarea></label>
            <label>Article body<textarea name="body" minlength="40" maxlength="30000" rows="12" required>{{ old('body') }}</textarea></label>
            <button class="button button-primary" type="submit">Save private draft</button>
        </form>
    @endif
</section>
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Article review and publication history</h2></div>
    @forelse ($articles as $article)
        <article class="dashboard-request-row">
            <div class="request-patient">
                <strong>{{ $article->title }}</strong>
                <span>{{ $article->clinic->name }} · {{ ucwords(str_replace('_', ' ', $article->status)) }} · By {{ $article->author->name }}</span>
                @if ($article->reviewer)<span>Reviewed by {{ $article->reviewer->name }}</span>@endif
                <p>{{ $article->summary }}</p>
                @if ($article->review_note)<p role="note">Review note: {{ $article->review_note }}</p>@endif
                @if ($article->published_at)<a href="{{ route('blog.guides.show', $article->slug) }}">Open published article</a>@endif
                @if (auth()->id() === $article->created_by && in_array($article->status, ['draft', 'rejected'], true))
                    <details><summary>Edit private draft</summary>
                        <form method="post" action="{{ route('organization.editorial.update', [$organization->slug, $article->id]) }}" class="cms-form-grid">
                            @csrf @method('put')
                            <label>Article title<input name="title" maxlength="160" value="{{ $article->title }}" required></label>
                            <label>Summary<textarea name="summary" maxlength="400" rows="2" required>{{ $article->summary }}</textarea></label>
                            <label>Article body<textarea name="body" minlength="40" maxlength="30000" rows="8" required>{{ $article->body }}</textarea></label>
                            <button class="button button-secondary button-small" type="submit">Save draft changes</button>
                        </form>
                    </details>
                @endif
            </div>
            <div class="request-actions">
                @if (auth()->id() === $article->created_by && in_array($article->status, ['draft', 'rejected'], true))
                    <form method="post" action="{{ route('organization.editorial.submit', [$organization->slug, $article->id]) }}">@csrf<button class="button button-small" type="submit">Submit for review</button></form>
                @elseif ($article->status === 'pending_approval' && auth()->user()->hasPermissionInOrganization('editorial.review', $organization->id) && auth()->id() !== $article->created_by)
                    <form method="post" action="{{ route('organization.editorial.approve', [$organization->slug, $article->id]) }}">@csrf<button class="button button-small" type="submit">Approve</button></form>
                    <form method="post" action="{{ route('organization.editorial.reject', [$organization->slug, $article->id]) }}">@csrf<label>Review note<textarea name="review_note" maxlength="1000" required></textarea></label><button class="button button-secondary button-small" type="submit">Return to author</button></form>
                @elseif ($article->status === 'approved' && auth()->id() === $article->approved_by)
                    <form method="post" action="{{ route('organization.editorial.publish', [$organization->slug, $article->id]) }}">@csrf<button class="button button-primary button-small" type="submit">Publish article</button></form>
                @endif
            </div>
        </article>
    @empty
        <p>No articles in the editorial queue yet.</p>
    @endforelse
    {{ $articles->links() }}
</section>
@endsection
