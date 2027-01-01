@extends('dashboard.layout')
@section('title', 'Editorial workflow')
@section('heading', 'Editorial workflow')
@section('intro', 'Doctor-authored articles stay private until a different authorized reviewer approves and publishes them.')
@section('content')
<section class="dashboard-card admin-section">
    @if (session('status'))<p class="workspace-success dashboard-alert" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif
    <div class="dashboard-card-heading editorial-list-heading">
        <div><h2>Articles</h2><p>Drafts, reviews and published articles</p></div>
        @if (auth()->user()->hasPermissionInOrganization('editorial.draft', $organization->id))
            <button type="button" class="button button-primary" data-editorial-open="editorial-create-dialog">Add draft</button>
        @endif
    </div>
    @forelse ($articles as $article)
        <article class="dashboard-request-row">
            <div class="request-patient">
                <strong>{{ $article->title }}</strong>
                <span>{{ $article->clinic->name }} · {{ ucwords(str_replace('_', ' ', $article->status)) }} · By {{ $article->author->name }}</span>
                @if ($article->reviewer)<span>Reviewed by {{ $article->reviewer->name }}</span>@endif
                <p>{{ $article->summary }}</p>
                @if ($article->review_note)<p role="note">Review note: {{ $article->review_note }}</p>@endif
                @if ($article->published_at)<a href="{{ route('blog.guides.show', $article->slug) }}">Open published article</a>@endif
            </div>
            <div class="request-actions">
                @if (auth()->id() === $article->created_by && in_array($article->status, ['draft', 'rejected'], true))
                    <button type="button" class="access-icon" data-editorial-open="editorial-edit-{{ $article->id }}" aria-label="Edit {{ $article->title }}" title="Edit draft"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 4 5 5M4 20l5-1L20 8a2 2 0 0 0-5-5L4 14l-1 7Z"/></svg></button>
                    <form method="post" action="{{ route('organization.editorial.submit', [$organization->slug, $article->id]) }}">@csrf<button class="button button-small" type="submit">Submit for review</button></form>
                @elseif ($article->status === 'pending_approval' && auth()->user()->hasPermissionInOrganization('editorial.review', $organization->id) && auth()->id() !== $article->created_by)
                    <form method="post" action="{{ route('organization.editorial.approve', [$organization->slug, $article->id]) }}">@csrf<button class="button button-small" type="submit">Approve</button></form>
                    <form method="post" action="{{ route('organization.editorial.reject', [$organization->slug, $article->id]) }}">@csrf<label>Review note<textarea name="review_note" maxlength="1000" required></textarea></label><button class="button button-secondary button-small" type="submit">Return to author</button></form>
                @elseif ($article->status === 'approved' && auth()->id() === $article->approved_by)
                    <form method="post" action="{{ route('organization.editorial.publish', [$organization->slug, $article->id]) }}">@csrf<button class="button button-primary button-small" type="submit">Publish article</button></form>
                @endif
            </div>
        </article>
        @if (auth()->id() === $article->created_by && in_array($article->status, ['draft', 'rejected'], true))
            <dialog class="desk-dialog editorial-dialog" id="editorial-edit-{{ $article->id }}" @if($errors->any() && old('_editorial_dialog') === 'editorial-edit-'.$article->id) data-reopen @endif aria-labelledby="editorial-edit-title-{{ $article->id }}">
                <header><h2 id="editorial-edit-title-{{ $article->id }}">Edit private draft</h2><button type="button" data-close aria-label="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
                <form method="post" action="{{ route('organization.editorial.update', [$organization->slug, $article->id]) }}" class="cms-form-grid editorial-form">
                    @csrf @method('put')<input type="hidden" name="_editorial_dialog" value="editorial-edit-{{ $article->id }}">
                    @if($errors->any() && old('_editorial_dialog') === 'editorial-edit-'.$article->id)<p class="editorial-dialog-error" role="alert">{{ $errors->first() }}</p>@endif
                    <label class="form-full">Article title<input name="title" maxlength="160" value="{{ old('_editorial_dialog') === 'editorial-edit-'.$article->id ? old('title', $article->title) : $article->title }}" required></label>
                    <label class="form-full">Summary<textarea name="summary" maxlength="400" rows="3" required>{{ old('_editorial_dialog') === 'editorial-edit-'.$article->id ? old('summary', $article->summary) : $article->summary }}</textarea></label>
                    <label class="form-full">Article body<textarea name="body" minlength="40" maxlength="30000" rows="8" required>{{ old('_editorial_dialog') === 'editorial-edit-'.$article->id ? old('body', $article->body) : $article->body }}</textarea></label>
                    <footer><button type="button" class="button button-secondary" data-close>Cancel</button><button class="button button-primary" type="submit">Save draft changes</button></footer>
                </form>
            </dialog>
        @endif
    @empty
        <p>No articles in the editorial queue yet.</p>
    @endforelse
    {{ $articles->links() }}
</section>
@if (auth()->user()->hasPermissionInOrganization('editorial.draft', $organization->id))
    <dialog class="desk-dialog editorial-dialog" id="editorial-create-dialog" @if($errors->any() && old('_editorial_dialog') === 'editorial-create-dialog') data-reopen @endif aria-labelledby="editorial-create-title">
        <header><h2 id="editorial-create-title">Add draft</h2><button type="button" data-close aria-label="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
        <form method="post" action="{{ route('organization.editorial.store', $organization->slug) }}" class="cms-form-grid editorial-form">
            @csrf<input type="hidden" name="_editorial_dialog" value="editorial-create-dialog">
            @if($errors->any() && old('_editorial_dialog') === 'editorial-create-dialog')<p class="editorial-dialog-error" role="alert">{{ $errors->first() }}</p>@endif
            <p class="editorial-form-note">Use reviewed, clinic-approved information. Drafts remain private until independent approval and publication.</p>
            <label>Clinic<select name="clinic_id" required><option value="">Choose a clinic</option>@foreach ($clinics as $clinic)<option value="{{ $clinic->id }}" @selected(old('_editorial_dialog') === 'editorial-create-dialog' && old('clinic_id') == $clinic->id)>{{ $clinic->name }}</option>@endforeach</select></label>
            <label>Article title<input name="title" maxlength="160" value="{{ old('_editorial_dialog') === 'editorial-create-dialog' ? old('title') : '' }}" required></label>
            <label class="form-full">Summary<textarea name="summary" maxlength="400" rows="3" required>{{ old('_editorial_dialog') === 'editorial-create-dialog' ? old('summary') : '' }}</textarea></label>
            <label class="form-full">Article body<textarea name="body" minlength="40" maxlength="30000" rows="12" required>{{ old('_editorial_dialog') === 'editorial-create-dialog' ? old('body') : '' }}</textarea></label>
            <footer><button type="button" class="button button-secondary" data-close>Cancel</button><button class="button button-primary" type="submit">Save private draft</button></footer>
        </form>
    </dialog>
@endif
@endsection
