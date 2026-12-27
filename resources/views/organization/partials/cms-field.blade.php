@php
    $label = $label ?? ucwords(str_replace(['_', '-', '.'], ' ', (string) $key));
    $label = is_string($label) ? $label : ucwords(str_replace(['_', '-', '.'], ' ', (string) $key));
    $id = 'cms-field-'.substr(sha1($name), 0, 12);
    $isObject = is_array($schema) && ! array_is_list($schema);
    $isList = is_array($schema) && array_is_list($schema);
    $isImage = preg_match('/(?:^|_)(?:image|photo|logo|favicon|icon_192|apple_touch_icon|shortcut_icon)(?:_|$)/i', (string) $key)
        && ! str_ends_with((string) $key, '_alt')
        && ! str_ends_with((string) $key, '_alt_text');
    $isArticleList = (string) $key === 'guides' && ! empty($schema) && array_is_list($schema);
    $isArticleField = in_array((string) $key, ['slug', 'body', 'read_time', 'author', 'published_at'], true)
        || $isArticleList;
@endphp

@if ($isObject)
    @if ($depth === 0)
        <div class="cms-form-grid cms-object-fields">
            @foreach ($schema as $childKey => $childSchema)
                @include('organization.partials.cms-field', [
                    'name' => $name.'['.$childKey.']',
                    'key' => (string) $childKey,
                    'label' => ucwords(str_replace(['_', '-'], ' ', (string) $childKey)),
                    'value' => is_array($value ?? null) && array_key_exists($childKey, $value) ? $value[$childKey] : $childSchema,
                    'schema' => $childSchema,
                    'media' => $media,
                    'depth' => $depth + 1,
                ])
            @endforeach
        </div>
    @else
        <details class="cms-object-section" @if ($depth === 1 && (in_array((string) $key, ['seo', 'hero', 'about', 'clinic', 'contact'], true) || $isArticleField)) open @endif>
            <summary>{{ $label }}</summary>
            <div class="cms-form-grid cms-object-fields">
                @foreach ($schema as $childKey => $childSchema)
                    @include('organization.partials.cms-field', [
                        'name' => $name.'['.$childKey.']',
                        'key' => (string) $childKey,
                        'label' => ucwords(str_replace(['_', '-'], ' ', (string) $childKey)),
                        'value' => is_array($value ?? null) && array_key_exists($childKey, $value) ? $value[$childKey] : $childSchema,
                        'schema' => $childSchema,
                        'media' => $media,
                        'depth' => $depth + 1,
                    ])
                @endforeach
            </div>
        </details>
    @endif
@elseif ($isList)
    @php
        $items = is_array($value ?? null) && array_is_list($value) ? $value : [];
        $itemSchema = count($schema) ? reset($schema) : '';
        $nextIndex = count($items);
    @endphp
    <section class="cms-repeater" data-cms-repeater data-next-index="{{ $nextIndex }}">
        <div class="cms-repeater-heading">
            <div>
                <h3>{{ $label }}</h3>
                <p>Add, edit or remove {{ strtolower($label) }}. Each entry is shown as its own card.</p>
            </div>
            <button type="button" class="cms-secondary-button" data-repeater-add>Add {{ rtrim($label, 's') }}</button>
        </div>
        <div class="cms-repeater-list" data-repeater-list>
            @foreach ($items as $index => $item)
                <article class="cms-repeater-item" data-repeater-item>
                    <div class="cms-repeater-item-heading">
                        <strong>{{ is_array($item) ? ($item['title'] ?? $item['question'] ?? $item['name'] ?? $label.' '.($index + 1)) : $label.' '.($index + 1) }}</strong>
                        <button type="button" class="cms-remove-button" data-repeater-remove aria-label="Remove {{ strtolower($label) }} {{ $index + 1 }}">Remove</button>
                    </div>
                    @include('organization.partials.cms-field', [
                        'name' => $name.'['.$index.']',
                        'key' => (string) $key,
                        'label' => $label.' details',
                        'value' => $item,
                        'schema' => $itemSchema,
                        'media' => $media,
                        'depth' => $depth + 1,
                    ])
                </article>
            @endforeach
        </div>
        <template data-repeater-template>
            <article class="cms-repeater-item" data-repeater-item>
                <div class="cms-repeater-item-heading">
                    <strong>New {{ strtolower(rtrim($label, 's')) }}</strong>
                    <button type="button" class="cms-remove-button" data-repeater-remove>Remove</button>
                </div>
                @include('organization.partials.cms-field', [
                    'name' => $name.'[__INDEX__]',
                    'key' => (string) $key,
                    'label' => $label.' details',
                    'value' => $itemSchema,
                    'schema' => $itemSchema,
                    'media' => $media,
                    'depth' => $depth + 1,
                ])
            </article>
        </template>
    </section>
@else
    @php
        $fieldValue = is_array($value ?? null) ? '' : ($value ?? '');
        $fieldType = is_bool($schema) ? 'boolean' : (is_int($schema) || is_float($schema) ? 'number' : 'text');
        $longText = in_array((string) $key, ['description', 'summary', 'answer', 'caption', 'body', 'paragraph', 'url'], true)
            || str_ends_with((string) $key, '_description');
        $isUrl = preg_match('/(?:url|href)$/i', (string) $key);
    @endphp
    <div class="cms-field @if ($longText) cms-field-wide @endif">
        <label for="{{ $id }}">{{ is_string($label) ? $label : 'Article details' }}</label>
        @if ($isImage)
            @php
                $currentMediaValue = $fieldValue === '' ? '' : (str_starts_with((string) $fieldValue, 'storage/') ? (string) $fieldValue : 'storage/'.ltrim((string) $fieldValue, '/'));
                $hasCurrentMedia = $currentMediaValue !== '' && $media->contains(fn ($asset) => 'storage/'.$asset->storage_path === $currentMediaValue);
            @endphp
            <select id="{{ $id }}" name="{{ $name }}" data-media-select>
                <option value="">No image selected</option>
                @if ($fieldValue !== '' && ! $hasCurrentMedia)
                    <option value="{{ $fieldValue }}" selected>Current website image (not in the media library)</option>
                @endif
                @foreach ($media as $asset)
                    <option value="{{ 'storage/'.$asset->storage_path }}" data-media-preview="{{ asset('storage/'.$asset->storage_path) }}" @selected($currentMediaValue === 'storage/'.$asset->storage_path)>
                        {{ $asset->caption ?: basename($asset->storage_path) }}@if ($asset->alt_text) — {{ $asset->alt_text }}@endif
                    </option>
                @endforeach
            </select>
            @if ($fieldValue !== '' && ! $hasCurrentMedia)
                <small class="cms-field-hint">This existing image is not managed by the media library yet. Upload or select a library image to replace it.</small>
            @endif
            <div class="cms-image-preview" data-media-preview-wrap @if ($fieldValue === '') hidden @endif>
                @if ($fieldValue !== '')
                    <img src="{{ asset($fieldValue) }}" alt="" loading="lazy">
                @else
                    <img src="" alt="" loading="lazy">
                @endif
            </div>
        @elseif ((string) $key === 'route')
            <select id="{{ $id }}" name="{{ $name }}">
                @foreach (['home' => 'Home page', 'about' => 'About page', 'services' => 'Services page', 'gallery' => 'Gallery', 'locations' => 'Locations', 'blog' => 'Blog', 'products.public' => 'Products', 'contact' => 'Contact page'] as $routeValue => $routeLabel)
                    <option value="{{ $routeValue }}" @selected($fieldValue === $routeValue)>{{ $routeLabel }}</option>
                @endforeach
            </select>
        @elseif ((string) $key === 'type')
            <select id="{{ $id }}" name="{{ $name }}">
                @foreach (['link' => 'Regular link', 'services' => 'Services menu', 'locations' => 'Locations menu'] as $typeValue => $typeLabel)
                    <option value="{{ $typeValue }}" @selected($fieldValue === $typeValue)>{{ $typeLabel }}</option>
                @endforeach
            </select>
        @elseif ((string) $key === 'tone')
            <select id="{{ $id }}" name="{{ $name }}">
                @foreach (['blue', 'peach', 'mint', 'lavender', 'yellow', 'sky'] as $tone)
                    <option value="{{ $tone }}" @selected($fieldValue === $tone)>{{ ucfirst($tone) }}</option>
                @endforeach
            </select>
        @elseif ($fieldType === 'boolean')
            <select id="{{ $id }}" name="{{ $name }}">
                <option value="1" @selected((bool) $fieldValue)>Enabled</option>
                <option value="0" @selected(! (bool) $fieldValue)>Disabled</option>
            </select>
        @elseif ($isUrl)
            @if (str_starts_with((string) $fieldValue, '/'))
                <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $fieldValue }}" maxlength="2000" placeholder="/blog/my-guide/">
            @else
                <input id="{{ $id }}" type="url" name="{{ $name }}" value="{{ $fieldValue }}" maxlength="2000" placeholder="https://">
            @endif
        @elseif ($fieldType === 'number')
            <input id="{{ $id }}" type="number" name="{{ $name }}" value="{{ $fieldValue }}" step="{{ is_int($schema) ? '1' : 'any' }}">
        @elseif (str_contains((string) $key, 'color') && preg_match('/^#[0-9a-f]{6}$/i', (string) $fieldValue))
            <input id="{{ $id }}" type="color" name="{{ $name }}" value="{{ $fieldValue }}">
        @elseif ($longText)
            <textarea id="{{ $id }}" name="{{ $name }}" rows="3" maxlength="12000">{{ $fieldValue }}</textarea>
        @else
            <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $fieldValue }}" maxlength="2000">
        @endif
    </div>
@endif
