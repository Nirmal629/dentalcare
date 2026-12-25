@extends('dashboard.layout')
@section('title','Content CMS')
@section('heading','Clinic content CMS')
@section('intro','Configure public website content by clinic.')
@section('content')
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
<section class="dashboard-card admin-section"><h2>Save content block</h2><form method="post" action="{{ route('organization.content.save',$organization->slug) }}" class="admin-form">@csrf<label>Clinic<select name="clinic_id"><option value="">Organization default</option>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label><label>Content key<input name="content_key" placeholder="home.hero.title" pattern="[a-z0-9._-]+" required></label><label>Title<input name="title" maxlength="240"></label><label>Body<textarea name="body" rows="6" maxlength="20000"></textarea></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published">Published</option></select></label><button class="desk-primary">Save content</button></form></section>
<section class="dashboard-card admin-section"><h2>Configured content</h2><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Key</th><th>Scope</th><th>Status</th><th>Updated</th></tr></thead><tbody>@forelse($content as $item)<tr><td>{{ $item->content_key }}</td><td>{{ $item->clinic_id ? optional($clinics->firstWhere('id',$item->clinic_id))->name : 'Organization default' }}</td><td>{{ ucfirst($item->status) }}</td><td>{{ $item->updated_at?->format('d M Y H:i') }}</td></tr>@empty<tr><td colspan="4">No CMS content configured yet.</td></tr>@endforelse</tbody></table></div></section>
@endsection
