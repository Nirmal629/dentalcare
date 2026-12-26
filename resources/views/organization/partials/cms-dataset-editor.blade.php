<form method="post" action="{{ route('organization.content.save', $organization->slug) }}" class="cms-dataset-form">
    @csrf
    <input type="hidden" name="cms_section" value="{{ match ($datasetKey) { 'site.homepage' => 'home', 'site.pages' => 'pages', 'site.copy' => 'copy', 'site.navigation' => 'navigation', default => 'clinic' } }}">
    <input type="hidden" name="content_key" value="{{ $datasetKey }}">
    <input type="hidden" name="status" value="published">

    @if ($errors->any())
        <div class="cms-form-errors" role="alert">
            <strong>Check these fields before saving:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="cms-form-grid">
        @include('organization.partials.cms-field', [
            'name' => 'dataset_value',
            'key' => $datasetKey,
            'label' => $datasetLabel,
            'value' => $datasetValue,
            'schema' => $datasetDefaults,
            'media' => $media,
            'depth' => 0,
        ])
    </div>

    <div class="cms-save-bar">
        <p>Changes will appear on the public website as soon as they are saved.</p>
        <button class="desk-primary" type="submit">Save and publish {{ strtolower($datasetLabel) }}</button>
    </div>
</form>
