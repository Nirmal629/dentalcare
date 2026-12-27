<?php

namespace App\Http\Controllers;

use App\Models\ClinicContent;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Services\CmsResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

class OrganizationContentController extends Controller
{
    private const WEBSITE_DATA_KEYS = [
        'site.homepage' => 'homepage',
        'site.pages' => 'pages',
        'site.clinic' => 'clinic',
        'site.navigation' => 'navigation',
        'site.copy' => 'copy',
    ];

    public function index(Request $request, Organization $organization)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $clinics = $organization->clinics()->where('status', 'active')
            ->when($membership->clinic_id, fn ($query) => $query->whereKey($membership->clinic_id))
            ->get();
        $content = ClinicContent::where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->orderBy('content_key')->get();
        $media = DB::table('cms_media')->where('organization_id', $organization->id)
            ->whereNull('clinic_id')
            ->latest('id')->get();

        $defaults = [
            'site.homepage' => config('homepage', []),
            'site.pages' => config('pages', []),
            'site.clinic' => config('clinic', []),
            'site.navigation' => config('site.navigation', []),
            'site.copy' => config('sitecopy', []),
        ];
        $websiteData = [];
        foreach ($defaults as $key => $default) {
            $record = $content->firstWhere('content_key', $key);
            $value = $record ? data_get($record->content, 'value', $default) : $default;
            if (old('content_key') === $key && is_array(old('dataset_value'))) {
                $value = $this->normalizeDatasetShape($default, old('dataset_value'));
            }
            $websiteData[$key] = is_array($value) ? CmsResolver::merge($default, $value) : $default;
        }

        $brandingSettings = [];
        foreach (['logo', 'favicon', 'icon_192', 'apple_touch_icon', 'shortcut_icon'] as $key) {
            $brandingSettings[$key] = old('branding.'.$key)
                ?? $content->firstWhere('content_key', 'site.'.$key)?->content['body']
                ?? '';
        }
        foreach (['primary_color', 'accent_color'] as $key) {
            $brandingSettings[$key] = old('theme.'.$key)
                ?? $content->firstWhere('content_key', 'theme.'.$key)?->content['body']
                ?? ($key === 'primary_color' ? '#0876bd' : '#0b858e');
        }
        $visibilitySettings = [];
        foreach (['reviews', 'about', 'services', 'smile-results', 'location'] as $key) {
            $value = old('visibility.'.$key)
                ?? $content->firstWhere('content_key', 'visibility.'.$key)?->content['title']
                ?? 'enabled';
            $visibilitySettings[$key] = ! in_array(strtolower((string) $value), ['0', 'false', 'disabled', 'no'], true);
        }

        return view('organization.content', compact(
            'organization',
            'clinics',
            'content',
            'media',
            'websiteData',
            'brandingSettings',
            'visibilitySettings',
        ))->with('websiteDefaults', $defaults);
    }

    public function save(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'clinic_id' => 'nullable|integer',
            'content_key' => 'required_without_all:branding,theme,visibility|nullable|string|max:160|regex:/^[a-z0-9._-]+$/',
            'title' => 'nullable|string|max:240',
            'body' => 'nullable|string|max:200000',
            'status' => 'nullable|in:draft,published',
            'dataset_value' => 'sometimes|array',
            'branding' => 'sometimes|array:logo,favicon,icon_192,apple_touch_icon,shortcut_icon',
            'branding.logo' => 'nullable|string|max:500',
            'branding.favicon' => 'nullable|string|max:500',
            'branding.icon_192' => 'nullable|string|max:500',
            'branding.apple_touch_icon' => 'nullable|string|max:500',
            'branding.shortcut_icon' => 'nullable|string|max:500',
            'theme' => 'sometimes|array:primary_color,accent_color',
            'theme.primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'visibility' => 'sometimes|array:reviews,about,services,smile-results,location',
            'visibility.*' => 'required|in:enabled,disabled',
        ]);
        $clinicId = $data['clinic_id'] ?? null;
        if (array_key_exists('branding', $data) || in_array($data['content_key'] ?? '', ['site.logo', 'site.favicon', 'site.icon_192', 'site.apple_touch_icon', 'site.shortcut_icon'], true)) {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
            abort_if($clinicId, 422, 'Branding must be saved for the whole organization.');
        }
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) ($clinicId ?? 0), 404);
        if ($clinicId) {
            abort_unless($organization->clinics()->whereKey($clinicId)->exists(), 404);
        }

        $hasSettings = isset($data['branding']) || isset($data['theme']) || isset($data['visibility']);
        $datasetKey = $data['content_key'] ?? null;
        if ($hasSettings) {
            $this->validateBrandingReferences($organization, $data['branding'] ?? []);
        }
        if ($datasetKey && in_array($datasetKey, [
            'site.logo',
            'site.favicon',
            'site.icon_192',
            'site.apple_touch_icon',
            'site.shortcut_icon',
        ], true)) {
            $this->validateBrandingReferences($organization, [substr($datasetKey, 5) => $data['body'] ?? ''], 'body');
        }
        if ($datasetKey && in_array($datasetKey, ['theme.primary_color', 'theme.accent_color'], true)
            && ! preg_match('/^#[0-9a-fA-F]{6}$/', $data['body'] ?? '')) {
            throw ValidationException::withMessages(['body' => 'Choose a valid six-digit theme color.']);
        }

        $contentData = null;
        if ($datasetKey && isset(self::WEBSITE_DATA_KEYS[$datasetKey])) {
            $errorKey = array_key_exists('dataset_value', $data) ? 'dataset_value' : 'body';
            if (array_key_exists('dataset_value', $data)) {
                $schema = match ($datasetKey) {
                    'site.homepage' => config('homepage', []),
                    'site.pages' => config('pages', []),
                    'site.clinic' => config('clinic', []),
                    'site.navigation' => config('site.navigation', []),
                    'site.copy' => config('sitecopy', []),
                };
                $decoded = $this->normalizeDatasetShape(
                    $schema,
                    $data['dataset_value'],
                );
                if ($datasetKey === 'site.homepage' && is_array($decoded['guides'] ?? null)) {
                    $this->normalizeGuides($decoded['guides'], $errorKey);
                }
            } else {
                try {
                    $decoded = json_decode($data['body'] ?? '', true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException) {
                    throw ValidationException::withMessages([$errorKey => 'Enter valid website content.']);
                }
            }
            if ($datasetKey === 'site.homepage' && is_array($decoded['guides'] ?? null)) {
                $this->normalizeGuides($decoded['guides'], $errorKey);
            }
            if (! is_array($decoded) || array_is_list($decoded)) {
                throw ValidationException::withMessages([$errorKey => 'Website content must be an object.']);
            }
            $this->validateWebsiteData($datasetKey, $decoded, $organization, $errorKey);
            $contentData = ['value' => $decoded];
        } elseif ($datasetKey) {
            $contentData = ['title' => $data['title'] ?? '', 'body' => $data['body'] ?? ''];
        }

        DB::transaction(function () use ($organization, $clinicId, $data, $contentData, $datasetKey, $request): void {
            if ($datasetKey && $contentData !== null) {
                $this->saveContentRecord(
                    $organization,
                    $clinicId,
                    $datasetKey,
                    $contentData,
                    $data['status'] ?? 'published',
                    $request->user()->id,
                );
            }
            foreach ($data['branding'] ?? [] as $key => $path) {
                $this->saveContentRecord(
                    $organization,
                    $clinicId,
                    'site.'.$key,
                    ['title' => '', 'body' => $path ?? ''],
                    'published',
                    $request->user()->id,
                );
            }
            foreach ($data['theme'] ?? [] as $key => $color) {
                $this->saveContentRecord(
                    $organization,
                    $clinicId,
                    'theme.'.$key,
                    ['title' => '', 'body' => $color ?? ''],
                    'published',
                    $request->user()->id,
                );
            }
            foreach ($data['visibility'] ?? [] as $key => $value) {
                $this->saveContentRecord(
                    $organization,
                    $clinicId,
                    'visibility.'.$key,
                    ['title' => $value, 'body' => ''],
                    'published',
                    $request->user()->id,
                );
            }
        });

        return $this->redirectToCmsSection($request, $organization, 'custom')
            ->with('status', 'Website changes saved and published.');
    }

    private function redirectToCmsSection(Request $request, Organization $organization, string $fallback): RedirectResponse
    {
        $allowedSections = ['home', 'pages', 'copy', 'navigation', 'clinic', 'branding', 'visibility', 'media', 'custom'];
        $section = $request->input('cms_section', $fallback);
        if (! in_array($section, $allowedSections, true)) {
            $section = $fallback;
        }

        return redirect()->to(route('organization.content.index', $organization->slug).'?section='.rawurlencode($section));
    }

    private function saveContentRecord(
        Organization $organization,
        ?int $clinicId,
        string $key,
        array $contentData,
        string $status,
        int $userId,
    ): void {
        $content = ClinicContent::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'clinic_id' => $clinicId,
                'content_key' => $key,
            ],
            [
                'content' => $contentData,
                'status' => $status,
                'updated_by' => $userId,
            ],
        );
        $content->revisions()->create([
            'content' => $content->content,
            'status' => $content->status,
            'created_by' => $userId,
        ]);
    }

    private function validateWebsiteData(string $key, array $value, Organization $organization, string $errorKey): void
    {
        $defaultKey = self::WEBSITE_DATA_KEYS[$key];
        $defaults = match ($defaultKey) {
            'homepage' => config('homepage', []),
            'pages' => config('pages', []),
            'clinic' => config('clinic', []),
            'navigation' => config('site.navigation', []),
            'copy' => config('sitecopy', []),
        };
        $compatible = $defaults;
        if ($key === 'site.homepage' && is_array($value['guides'] ?? null)) {
            $compatible['guides'] = array_map(function (array $guide): array {
                foreach (config('homepage.guides.0', []) as $field => $default) {
                    $guide[$field] ??= $default;
                }

                return $guide;
            }, $value['guides']);
        }
        $this->assertCompatibleData($compatible, $value, $key, $errorKey);

        if ($defaultKey === 'navigation') {
            $allowedRoutes = ['home', 'about', 'services', 'gallery', 'locations', 'blog', 'products.public', 'contact'];
            foreach ($value['primary'] ?? [] as $item) {
                if (! in_array($item['route'] ?? null, $allowedRoutes, true)
                    || ! in_array($item['type'] ?? null, ['link', 'services', 'locations'], true)) {
                    throw ValidationException::withMessages(['body' => 'Navigation items must use a supported public route and menu type.']);
                }
            }
            foreach (['company', 'help'] as $group) {
                foreach ($value['footer'][$group]['items'] ?? [] as $item) {
                    if (! in_array($item['route'] ?? null, $allowedRoutes, true)) {
                        throw ValidationException::withMessages(['body' => 'Footer items must use a supported public route.']);
                    }
                }
            }
        }

        $this->validateSafeUrls($value, $errorKey);
        $this->validateMediaReferences($value, $organization, $errorKey);
    }

    private function normalizeGuides(array &$guides, string $errorKey): void
    {
        $defaults = config('homepage.guides.0', []);
        foreach ($guides as $index => $guide) {
            if (! is_array($guide)) {
                throw ValidationException::withMessages([$errorKey => "Guide {$index} must be an object."]);
            }
            foreach ($defaults as $field => $default) {
                if (! array_key_exists($field, $guide)) {
                    $guide[$field] = $default;
                }
            }
            if (! is_string($guide['slug']) || ! preg_match('/^[a-z0-9-]+$/', $guide['slug'])) {
                throw ValidationException::withMessages([$errorKey => "Guide {$index} needs a valid article slug."]);
            }
            $guide['url'] = route('blog.guides.show', $guide['slug']);
            foreach (config('homepage.guides.0', []) as $field => $default) {
                $guide[$field] ??= $default;
            }
            $guides[$index] = $guide;
        }
        $guides = array_values($guides);
    }

    private function normalizeDatasetShape(array $defaults, array $value): array
    {
        if (array_is_list($defaults)) {
            $itemSchema = $defaults[0] ?? null;

            return array_values(array_map(
                fn ($item) => is_array($item) && is_array($itemSchema)
                    ? $this->normalizeDatasetShape($itemSchema, $item)
                    : $item,
                $value,
            ));
        }

        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $value)) {
                continue;
            }
            if (is_array($default) && is_array($value[$key])) {
                $value[$key] = $this->normalizeDatasetShape($default, $value[$key]);
            } elseif (is_bool($default) && is_string($value[$key])) {
                $value[$key] = filter_var($value[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value[$key];
            } elseif (is_int($default) && is_string($value[$key]) && is_numeric($value[$key])) {
                $value[$key] = (int) $value[$key];
            } elseif (is_float($default) && is_string($value[$key]) && is_numeric($value[$key])) {
                $value[$key] = (float) $value[$key];
            }
        }

        return $value;
    }

    private function assertCompatibleData(array $defaults, array $value, string $path, string $errorKey): void
    {
        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $value)) {
                throw ValidationException::withMessages([$errorKey => "Website content is missing required field [{$path}.{$key}]."]);
            }

            $provided = $value[$key];
            if (is_array($default)) {
                if (! is_array($provided) || array_is_list($default) !== array_is_list($provided)) {
                    throw ValidationException::withMessages([$errorKey => "Website field [{$path}.{$key}] has the wrong shape."]);
                }
                if (! array_is_list($default)) {
                    $this->assertCompatibleData($default, $provided, $path.'.'.$key, $errorKey);
                } elseif ($default !== []) {
                    foreach ($provided as $index => $item) {
                        if (is_array($default[0])) {
                            if (! is_array($item) || array_is_list($item)) {
                                throw ValidationException::withMessages([$errorKey => "Website field [{$path}.{$key}.{$index}] must be an object."]);
                            }
                            $this->assertCompatibleData($default[0], $item, $path.'.'.$key.'.'.$index, $errorKey);
                        } elseif (gettype($item) !== gettype($default[0])) {
                            throw ValidationException::withMessages([$errorKey => "Website field [{$path}.{$key}.{$index}] has the wrong value type."]);
                        }
                    }
                }

                continue;
            }

            if ($default === null ? $provided !== null && ! is_string($provided) : gettype($provided) !== gettype($default)) {
                throw ValidationException::withMessages([$errorKey => "Website field [{$path}.{$key}] has the wrong value type."]);
            }
        }
    }

    private function validateSafeUrls(array $data, string $errorKey, string $parentKey = ''): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->validateSafeUrls($value, $errorKey, (string) $key);

                continue;
            }

            if (! is_string($value) || $value === '' || ! preg_match('/(?:^|_)(?:url|href)$/i', (string) $key)) {
                continue;
            }

            $scheme = parse_url($value, PHP_URL_SCHEME);
            if (! in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                throw ValidationException::withMessages([$errorKey => "Website URL [{$parentKey}.{$key}] must use HTTP or HTTPS."]);
            }
        }
    }

    private function validateMediaReferences(array $data, Organization $organization, string $errorKey, string $parentKey = ''): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->validateMediaReferences($value, $organization, $errorKey, (string) $key);

                continue;
            }

            $isImageField = preg_match('/(?:^|_)(?:image|photo|logo|favicon|icon_192|apple_touch_icon|shortcut_icon)(?:_|$)/i', (string) $key)
                && ! str_ends_with((string) $key, '_alt')
                && ! str_ends_with((string) $key, '_alt_text');
            if (! $isImageField || ! is_string($value) || $value === '' || ! str_starts_with($value, 'storage/')) {
                continue;
            }

            $storagePath = substr($value, strlen('storage/'));
            $exists = DB::table('cms_media')
                ->where('organization_id', $organization->id)
                ->whereNull('clinic_id')
                ->where('storage_path', $storagePath)
                ->where('status', 'published')
                ->exists();
            if (! $exists) {
                throw ValidationException::withMessages([$errorKey => "Choose an image from this organization’s media library for [{$parentKey}.{$key}]."]);
            }
        }
    }

    private function validateBrandingReferences(Organization $organization, array $branding, string $errorPrefix = 'branding'): void
    {
        foreach ($branding as $key => $path) {
            if (! is_string($path) || $path === '' || ! str_starts_with($path, 'storage/')) {
                continue;
            }
            $exists = DB::table('cms_media')
                ->where('organization_id', $organization->id)
                ->whereNull('clinic_id')
                ->where('storage_path', substr($path, strlen('storage/')))
                ->where('status', 'published')
                ->exists();
            if (! $exists) {
                $errorKey = $errorPrefix === 'body' ? 'body' : "{$errorPrefix}.{$key}";
                throw ValidationException::withMessages([$errorKey => 'Choose an image from this organization’s media library.']);
            }
        }
    }

    public function upload(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'clinic_id' => 'nullable|integer',
            'media' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
            'alt_text' => 'required|string|max:240',
            'caption' => 'nullable|string|max:500',
        ]);
        $clinicId = $data['clinic_id'] ?? null;
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) ($clinicId ?? 0), 404);
        if ($clinicId) {
            abort_unless($organization->clinics()->whereKey($clinicId)->exists(), 404);
        }
        $file = $data['media'];
        $path = $file->store('cms/'.$organization->id, 'public');
        try {
            DB::table('cms_media')->insert([
                'organization_id' => $organization->id,
                'clinic_id' => $clinicId,
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'alt_text' => $data['alt_text'],
                'caption' => $data['caption'] ?? null,
                'uploaded_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $this->redirectToCmsSection($request, $organization, 'media')->with('status', 'Image uploaded to the media library.');
    }

    public function deleteMedia(Request $request, Organization $organization, int $media)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = DB::table('cms_media')->where('organization_id', $organization->id)->where('id', $media)->firstOrFail();
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) ($record->clinic_id ?? 0), 404);
        $referenced = ClinicContent::where('organization_id', $organization->id)
            ->where(fn ($query) => $query
                ->whereJsonContains('content', $record->storage_path)
                ->orWhereJsonContains('content', 'storage/'.$record->storage_path));
        abort_if($referenced->exists(), 409, 'Media is referenced by published content and cannot be deleted.');
        Storage::disk('public')->delete($record->storage_path);
        DB::table('cms_media')->where('id', $record->id)->delete();
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'cms.media_deleted',
            'subject_type' => 'CmsMedia',
            'subject_id' => (string) $record->id,
            'metadata' => ['storage_path' => $record->storage_path],
            'ip_address' => $request->ip(),
        ]);

        return $this->redirectToCmsSection($request, $organization, 'media')->with('status', 'Image deleted.');
    }

    public function updateMedia(Request $request, Organization $organization, int $media)
    {
        $data = $request->validate([
            'alt_text' => 'required|string|max:240',
            'caption' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0|max:100000',
        ]);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = DB::table('cms_media')->where('organization_id', $organization->id)->where('id', $media)->firstOrFail();
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) ($record->clinic_id ?? 0), 404);
        DB::table('cms_media')->where('id', $record->id)->update([
            'alt_text' => $data['alt_text'],
            'caption' => $data['caption'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'updated_at' => now(),
        ]);
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'cms.media_updated',
            'subject_type' => 'CmsMedia',
            'subject_id' => (string) $record->id,
            'metadata' => $data,
            'ip_address' => $request->ip(),
        ]);

        return $this->redirectToCmsSection($request, $organization, 'media')->with('status', 'Image details saved.');
    }
}
