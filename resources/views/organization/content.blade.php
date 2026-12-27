@extends('dashboard.layout')

@section('title', 'Website CMS')
@section('heading', 'Website CMS')
@section('intro', 'Update your public website with simple forms. No code or storage paths required.')

@section('content')
    <p><a href="{{ route('organization.publishing.index', $organization->slug) }}">Manage video drafts, approvals and website publishing</a></p>
    <p><a href="{{ route('organization.reviews.index', $organization->slug) }}">Manage visitor reviews and approvals</a></p>
    @if (session('status'))
        <p role="status" class="form-success">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="cms-form-errors" role="alert">
            <strong>Some changes need your attention.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="dashboard-card admin-section cms-workspace">
        <div class="dashboard-card-heading cms-workspace-heading">
            <div>
                <h2>Manage {{ $organization->name }} website</h2>
                <p class="admin-card-intro">Choose a section, make your changes, then save once. Your published website updates immediately.</p>
            </div>
            <a class="cms-secondary-button" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Preview public website</a>
        </div>

        <nav class="cms-tabs" aria-label="Website content sections" role="tablist" data-cms-tabs>
            <button type="button" class="cms-tab" id="cms-tab-home" role="tab" aria-controls="cms-panel-home" aria-selected="true" data-cms-tab="home">Homepage</button>
            <button type="button" class="cms-tab" id="cms-tab-pages" role="tab" aria-controls="cms-panel-pages" aria-selected="false" data-cms-tab="pages">Pages & services</button>
            <button type="button" class="cms-tab" id="cms-tab-copy" role="tab" aria-controls="cms-panel-copy" aria-selected="false" data-cms-tab="copy">Website text</button>
            <button type="button" class="cms-tab" id="cms-tab-navigation" role="tab" aria-controls="cms-panel-navigation" aria-selected="false" data-cms-tab="navigation">Menus & footer</button>
            <button type="button" class="cms-tab" id="cms-tab-clinic" role="tab" aria-controls="cms-panel-clinic" aria-selected="false" data-cms-tab="clinic">Clinic details</button>
            <button type="button" class="cms-tab" id="cms-tab-branding" role="tab" aria-controls="cms-panel-branding" aria-selected="false" data-cms-tab="branding">Logo & colors</button>
            <button type="button" class="cms-tab" id="cms-tab-visibility" role="tab" aria-controls="cms-panel-visibility" aria-selected="false" data-cms-tab="visibility">Sections shown</button>
            <button type="button" class="cms-tab" id="cms-tab-media" role="tab" aria-controls="cms-panel-media" aria-selected="false" data-cms-tab="media">Images</button>
            <button type="button" class="cms-tab" id="cms-tab-custom" role="tab" aria-controls="cms-panel-custom" aria-selected="false" data-cms-tab="custom">Other content</button>
        </nav>

        <section id="cms-panel-home" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-home" data-cms-panel="home">
            <div class="cms-section-heading">
                <div><h2>Homepage and articles</h2><p>Change the main banner, highlights, services, reviews, FAQs and published guide cards. Open a guide card to edit its local article content.</p></div>
            </div>
            @include('organization.partials.cms-dataset-editor', [
                'datasetKey' => 'site.homepage',
                'datasetLabel' => 'homepage',
                'datasetValue' => $websiteData['site.homepage'],
                'datasetDefaults' => $websiteDefaults['site.homepage'],
            ])
        </section>

        <section id="cms-panel-pages" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-pages" data-cms-panel="pages" hidden>
            <div class="cms-section-heading">
                <div><h2>Pages and services</h2><p>Update service descriptions, team profiles, gallery images, locations and other public pages.</p></div>
            </div>
            @include('organization.partials.cms-dataset-editor', [
                'datasetKey' => 'site.pages',
                'datasetLabel' => 'pages and services',
                'datasetValue' => $websiteData['site.pages'],
                'datasetDefaults' => $websiteDefaults['site.pages'],
            ])
        </section>

        <section id="cms-panel-copy" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-copy" data-cms-panel="copy" hidden>
            <div class="cms-section-heading">
                <div><h2>Website text</h2><p>Manage buttons, headings, contact form instructions and the words shown across your website.</p></div>
            </div>
            @include('organization.partials.cms-dataset-editor', [
                'datasetKey' => 'site.copy',
                'datasetLabel' => 'website text',
                'datasetValue' => $websiteData['site.copy'],
                'datasetDefaults' => $websiteDefaults['site.copy'],
            ])
        </section>

        <section id="cms-panel-navigation" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-navigation" data-cms-panel="navigation" hidden>
            <div class="cms-section-heading">
                <div><h2>Menus and footer</h2><p>Change menu labels, order, links and footer groups.</p></div>
            </div>
            @include('organization.partials.cms-dataset-editor', [
                'datasetKey' => 'site.navigation',
                'datasetLabel' => 'menus and footer',
                'datasetValue' => $websiteData['site.navigation'],
                'datasetDefaults' => $websiteDefaults['site.navigation'],
            ])
        </section>

        <section id="cms-panel-clinic" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-clinic" data-cms-panel="clinic" hidden>
            <div class="cms-section-heading">
                <div><h2>Clinic details</h2><p>Keep your public name, address, phone, email and opening hours current.</p></div>
            </div>
            @include('organization.partials.cms-dataset-editor', [
                'datasetKey' => 'site.clinic',
                'datasetLabel' => 'clinic details',
                'datasetValue' => $websiteData['site.clinic'],
                'datasetDefaults' => $websiteDefaults['site.clinic'],
            ])
        </section>

        <section id="cms-panel-branding" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-branding" data-cms-panel="branding" hidden>
            <div class="cms-section-heading">
                <div><h2>Logo and colors</h2><p>Select images from your library. Upload a logo or icon in the Images section if it is not listed.</p></div>
            </div>
            <form method="post" action="{{ route('organization.content.save', $organization->slug) }}" class="cms-dataset-form">
                @csrf
                <input type="hidden" name="cms_section" value="branding">
                @foreach (['Logo' => 'logo', 'Browser icon' => 'favicon', 'Large browser icon' => 'icon_192', 'Apple touch icon' => 'apple_touch_icon', 'Shortcut icon' => 'shortcut_icon'] as $label => $key)
                    @php
                        $currentPath = $brandingSettings[$key] ?? '';
                        $currentValue = $currentPath === '' ? '' : (str_starts_with($currentPath, 'storage/') ? $currentPath : 'storage/'.ltrim($currentPath, '/'));
                        $currentInLibrary = $currentValue !== '' && $media->contains(fn ($asset) => 'storage/'.$asset->storage_path === $currentValue);
                    @endphp
                    <div class="cms-field cms-brand-field">
                        <label for="branding-{{ $key }}">{{ $label }}</label>
                        <select id="branding-{{ $key }}" name="branding[{{ $key }}]" data-media-select>
                            <option value="">Do not show a {{ strtolower($label) }}</option>
                            @if ($currentPath !== '' && ! $currentInLibrary)
                                <option value="{{ $currentPath }}" selected>Current image (not in the media library)</option>
                            @endif
                            @foreach ($media as $asset)
                                <option value="{{ 'storage/'.$asset->storage_path }}" data-media-preview="{{ asset('storage/'.$asset->storage_path) }}" @selected($currentValue === 'storage/'.$asset->storage_path)>
                                    {{ $asset->caption ?: basename($asset->storage_path) }}@if ($asset->alt_text) — {{ $asset->alt_text }}@endif
                                </option>
                            @endforeach
                        </select>
                        <div class="cms-image-preview" data-media-preview-wrap @if ($currentPath === '') hidden @endif>
                            <img src="{{ $currentPath === '' ? '' : asset($currentPath) }}" alt="" loading="lazy">
                        </div>
                    </div>
                @endforeach
                <div class="cms-form-grid cms-settings-grid">
                    <div class="cms-field">
                        <label for="theme-primary-color">Primary color</label>
                        <input id="theme-primary-color" type="color" name="theme[primary_color]" value="{{ $brandingSettings['primary_color'] ?? '#0876bd' }}">
                    </div>
                    <div class="cms-field">
                        <label for="theme-accent-color">Accent color</label>
                        <input id="theme-accent-color" type="color" name="theme[accent_color]" value="{{ $brandingSettings['accent_color'] ?? '#0b858e' }}">
                    </div>
                </div>
                <div class="cms-save-bar">
                    <p>One organization logo is shared by the website and all dashboards. Only Super Admin can change branding.</p>
                    <button class="desk-primary" type="submit" @disabled(!auth()->user()->isOrganizationSuperAdmin($organization->id))>Save branding and colors</button>
                </div>
            </form>
        </section>

        <section id="cms-panel-visibility" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-visibility" data-cms-panel="visibility" hidden>
            <div class="cms-section-heading">
                <div><h2>Homepage sections</h2><p>Choose which optional sections visitors can see.</p></div>
            </div>
            <form method="post" action="{{ route('organization.content.save', $organization->slug) }}" class="cms-visibility-form">
                @csrf
                <input type="hidden" name="cms_section" value="visibility">
                @foreach (['reviews' => 'Patient reviews', 'about' => 'About the clinic', 'services' => 'Services', 'smile-results' => 'Smile results', 'location' => 'Clinic location'] as $key => $label)
                    <label class="cms-visibility-card">
                        <span><strong>{{ $label }}</strong><small>Show or hide this section on the public homepage.</small></span>
                        <select name="visibility[{{ $key }}]">
                            <option value="enabled" @selected(($visibilitySettings[$key] ?? true) === true)>Shown</option>
                            <option value="disabled" @selected(($visibilitySettings[$key] ?? true) === false)>Hidden</option>
                        </select>
                    </label>
                @endforeach
                <div class="cms-save-bar">
                    <p>All section visibility choices are saved together.</p>
                    <button class="desk-primary" type="submit">Save visibility</button>
                </div>
            </form>
        </section>

        <section id="cms-panel-media" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-media" data-cms-panel="media" hidden>
            <div class="cms-section-heading">
                <div><h2>Website images</h2><p>Upload images once, then select them from Homepage, Pages or Logo and colors. Use JPG, PNG or WebP.</p></div>
            </div>
            <form method="post" action="{{ route('organization.content.media.upload', $organization->slug) }}" enctype="multipart/form-data" class="cms-upload-card">
                @csrf
                <input type="hidden" name="cms_section" value="media">
                <label class="cms-upload-dropzone">
                    <span class="cms-upload-icon" aria-hidden="true">+</span>
                    <strong>Choose an image to upload</strong>
                    <small>JPG, PNG or WebP · up to 5 MB</small>
                    <input type="file" name="media" accept="image/jpeg,image/png,image/webp" required>
                </label>
                <div class="cms-form-grid">
                    <div class="cms-field">
                        <label for="cms-image-alt">Alternative text</label>
                        <input id="cms-image-alt" name="alt_text" maxlength="240" required placeholder="Describe the image for visitors using screen readers">
                    </div>
                    <div class="cms-field">
                        <label for="cms-image-caption">Image name (optional)</label>
                        <input id="cms-image-caption" name="caption" maxlength="500" placeholder="For example, Clinic reception">
                    </div>
                </div>
                <button class="desk-primary" type="submit">Upload image</button>
            </form>

            <div class="cms-media-grid">
                @forelse ($media as $asset)
                    <article class="cms-media-card">
                        <div class="cms-media-preview">
                            <img src="{{ asset('storage/'.$asset->storage_path) }}" alt="{{ $asset->alt_text }}" loading="lazy">
                        </div>
                        <form method="post" action="{{ route('organization.content.media.update', [$organization->slug, $asset->id]) }}" class="cms-media-details">
                            @csrf @method('put')
                            <input type="hidden" name="cms_section" value="media">
                            <label>Image name<input name="caption" value="{{ $asset->caption }}" maxlength="500"></label>
                            <label>Alternative text<input name="alt_text" value="{{ $asset->alt_text }}" maxlength="240" required></label>
                            <input type="hidden" name="sort_order" value="{{ $asset->sort_order }}">
                            <div class="cms-media-actions">
                                <button class="cms-secondary-button" type="submit">Save details</button>
                            </div>
                        </form>
                        <form method="post" action="{{ route('organization.content.media.delete', [$organization->slug, $asset->id]) }}" onsubmit="return confirm('Delete this image? Images used on your website cannot be deleted.')">
                            @csrf @method('delete')<input type="hidden" name="cms_section" value="media">
                            <button class="cms-remove-button" type="submit">Delete image</button>
                        </form>
                    </article>
                @empty
                    <div class="cms-media-empty">
                        <strong>No website images yet</strong>
                        <p>Upload your logo, banner and other website images here. They will be available in the website forms.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section id="cms-panel-custom" class="cms-editor-panel" role="tabpanel" aria-labelledby="cms-tab-custom" data-cms-panel="custom" hidden>
            <div class="cms-section-heading">
                <div><h2>Other website content</h2><p>Manage organization-specific content that does not belong to the standard website sections.</p></div>
            </div>
            <form method="post" action="{{ route('organization.content.save', $organization->slug) }}" class="cms-custom-form">
                @csrf
                <input type="hidden" name="cms_section" value="custom">
                <div class="cms-form-grid">
                    <div class="cms-field"><label for="custom-content-key">Content key</label><input id="custom-content-key" name="content_key" required pattern="[a-z0-9._\-]+" placeholder="custom.section.title"></div>
                    <div class="cms-field"><label for="custom-content-title">Title</label><input id="custom-content-title" name="title" maxlength="240"></div>
                    <div class="cms-field cms-field-wide"><label for="custom-content-body">Text</label><textarea id="custom-content-body" name="body" rows="4" maxlength="12000"></textarea></div>
                    <div class="cms-field"><label for="custom-content-status">Visibility</label><select id="custom-content-status" name="status"><option value="draft">Save as draft</option><option value="published">Publish now</option></select></div>
                </div>
                <div class="cms-save-bar"><p>Use a unique key for each custom record.</p><button class="desk-primary" type="submit">Save content</button></div>
            </form>
            <div class="cms-custom-list">
                <h3>Other saved records</h3>
                <div class="audit-table-wrap">
                    <table class="audit-table admin-table">
                        <thead><tr><th>Content name</th><th>Visibility</th><th>Last updated</th></tr></thead>
                        <tbody>
                            @forelse ($content->reject(fn ($record) => in_array($record->content_key, ['site.homepage', 'site.pages', 'site.clinic', 'site.navigation', 'site.copy'], true) || str_starts_with($record->content_key, 'site.') || str_starts_with($record->content_key, 'theme.') || str_starts_with($record->content_key, 'visibility.')) as $record)
                                <tr><td>{{ $record->content_key }}</td><td>{{ ucfirst($record->status) }}</td><td>{{ $record->updated_at }}</td></tr>
                            @empty
                                <tr><td colspan="3">No other content has been added.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <script>
        (() => {
            const tabList = document.querySelector('[data-cms-tabs]');
            if (tabList) {
                const tabs = Array.from(tabList.querySelectorAll('[data-cms-tab]'));
                const panels = Array.from(document.querySelectorAll('[data-cms-panel]'));
                const activate = (name, focus = false) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.cmsTab === name;
                        tab.setAttribute('aria-selected', String(selected));
                        tab.classList.toggle('is-active', selected);
                        tab.tabIndex = selected ? 0 : -1;
                        if (selected && focus) tab.focus();
                    });
                    panels.forEach((panel) => { panel.hidden = panel.dataset.cmsPanel !== name; });
                    const url = new URL(window.location.href);
                    url.searchParams.set('section', name);
                    window.history.replaceState({}, '', url);
                };
                const requested = @json(old('cms_section')) || new URLSearchParams(window.location.search).get('section');
                const aliases = { services: 'pages', gallery: 'pages', locations: 'pages', blog: 'pages', products: 'pages', theme: 'branding', reviews: 'custom', seo: 'custom', media: 'media' };
                const requestedTab = aliases[requested] || requested;
                activate(tabs.some((tab) => tab.dataset.cmsTab === requestedTab) ? requestedTab : 'home');
                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activate(tab.dataset.cmsTab));
                    tab.addEventListener('keydown', (event) => {
                        let target = null;
                        if (event.key === 'ArrowRight') target = tabs[(index + 1) % tabs.length];
                        if (event.key === 'ArrowLeft') target = tabs[(index - 1 + tabs.length) % tabs.length];
                        if (event.key === 'Home') target = tabs[0];
                        if (event.key === 'End') target = tabs[tabs.length - 1];
                        if (target) {
                            event.preventDefault();
                            activate(target.dataset.cmsTab, true);
                        }
                    });
                });
            }

            document.addEventListener('click', (event) => {
                const add = event.target.closest('[data-repeater-add]');
                if (add) {
                    const repeater = add.closest('[data-cms-repeater]');
                    const template = repeater.querySelector('[data-repeater-template]');
                    const index = Number(repeater.dataset.nextIndex);
                    repeater.dataset.nextIndex = String(index + 1);
                    const fragment = template.content.cloneNode(true);
                    fragment.querySelectorAll('[name], [id], [for]').forEach((element) => {
                        ['name', 'id', 'for'].forEach((attribute) => {
                            if (element.hasAttribute(attribute)) {
                                element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', String(index)));
                            }
                        });
                    });
                    repeater.querySelector('[data-repeater-list]').append(fragment);
                    return;
                }

                const remove = event.target.closest('[data-repeater-remove]');
                if (remove) remove.closest('[data-repeater-item]').remove();
            });

            document.addEventListener('change', (event) => {
                const select = event.target.closest('[data-media-select]');
                if (!select) return;
                const preview = select.parentElement.querySelector('[data-media-preview-wrap]');
                const image = preview.querySelector('img');
                const option = select.selectedOptions[0];
                const source = option.dataset.mediaPreview || (option.value && !option.value.startsWith('storage/') ? `/${option.value.replace(/^\/+/, '')}` : '');
                image.src = source;
                preview.hidden = source === '';
            });
        })();
    </script>
@endsection
