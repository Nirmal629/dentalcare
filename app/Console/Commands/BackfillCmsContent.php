<?php

namespace App\Console\Commands;

use App\Models\ClinicContent;
use App\Models\Organization;
use App\Services\CmsResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackfillCmsContent extends Command
{
    protected $signature = 'cms:backfill-static {organization?}';

    protected $description = 'Backfill configured public website content into CMS without overwriting edits';

    public function handle(): int
    {
        $organizations = $this->argument('organization')
            ? Organization::where('slug', $this->argument('organization'))->get()
            : Organization::query()->get();

        foreach ($organizations as $organization) {
            $blocks = [
                'site.homepage' => config('homepage', []),
                'site.pages' => config('pages', []),
                'site.clinic' => config('clinic', []),
                'site.navigation' => config('site.navigation', []),
                'site.copy' => config('sitecopy', []),
            ];

            $storedPaths = [];
            try {
                DB::transaction(function () use ($organization, $blocks, &$storedPaths): void {
                    foreach ($blocks as $key => $value) {
                        $record = ClinicContent::firstOrCreate(
                            ['organization_id' => $organization->id, 'clinic_id' => null, 'content_key' => $key],
                            ['content' => ['value' => $value], 'status' => 'published'],
                        );
                        if ($key === 'site.copy' && ! $record->wasRecentlyCreated) {
                            $current = data_get($record->content, 'value');
                            if (is_array($current)) {
                                $merged = CmsResolver::merge($value, $current);
                                if ($merged !== $current) {
                                    $record->update(['content' => ['value' => $merged]]);
                                }
                            }
                        }
                    }

                    foreach ([
                        'site.logo' => 'images/endocare-logo.svg',
                        'site.favicon' => 'favicon-32.png',
                        'site.icon_192' => 'favicon-192.png',
                        'site.apple_touch_icon' => 'apple-touch-icon.png',
                        'site.shortcut_icon' => 'favicon.ico',
                    ] as $key => $path) {
                        ClinicContent::firstOrCreate(
                            ['organization_id' => $organization->id, 'clinic_id' => null, 'content_key' => $key],
                            ['content' => ['title' => '', 'body' => $path], 'status' => 'published'],
                        );
                    }

                    $home = config('homepage', []);
                    $pages = config('pages', []);
                    $legacyBlocks = [
                        'home.hero_title' => ['title' => data_get($home, 'hero.title', ''), 'body' => ''],
                        'home.hero_description' => ['title' => '', 'body' => data_get($home, 'hero.description', '')],
                        'about.hero_title' => ['title' => data_get($pages, 'about.hero_title', ''), 'body' => ''],
                        'about.hero_description' => ['title' => '', 'body' => data_get($pages, 'about.hero_description', '')],
                    ];
                    foreach (data_get($pages, 'services', []) as $slug => $service) {
                        $legacyBlocks['services.'.$slug.'.title'] = ['title' => $service['title'] ?? $service['nav_title'] ?? $slug, 'body' => ''];
                        $legacyBlocks['services.'.$slug.'.description'] = ['title' => '', 'body' => $service['hero_description'] ?? $service['intro'] ?? ''];
                    }
                    foreach ($legacyBlocks as $key => $content) {
                        ClinicContent::firstOrCreate(
                            ['organization_id' => $organization->id, 'clinic_id' => null, 'content_key' => $key],
                            ['content' => $content, 'status' => 'published'],
                        );
                    }
                    $this->importWebsiteAssets($organization, $blocks, $storedPaths);
                });
            } catch (Throwable $exception) {
                foreach ($storedPaths as $path) {
                    Storage::disk('public')->delete($path);
                }
                throw $exception;
            }

            $this->info('Backfilled '.$organization->slug.' ('.count($blocks).' website datasets and managed media references)');
        }

        return self::SUCCESS;
    }

    private function importWebsiteAssets(Organization $organization, array $blocks, array &$storedPaths): void
    {
        $userId = $organization->users()->orderBy('users.id')->value('users.id');
        if (! $userId) {
            $this->warn('Skipped legacy image import for '.$organization->slug.': add an organization member before importing media.');

            return;
        }

        foreach (array_keys($blocks) as $key) {
            $record = ClinicContent::where('organization_id', $organization->id)
                ->whereNull('clinic_id')
                ->where('content_key', $key)
                ->first();
            if (! $record || ! is_array(data_get($record->content, 'value'))) {
                continue;
            }

            $value = data_get($record->content, 'value');
            $updated = $this->importAssetValues($value, $organization, (int) $userId, $storedPaths);
            if ($updated !== $value) {
                $record->update(['content' => ['value' => $updated]]);
                $record->revisions()->create([
                    'content' => $record->content,
                    'status' => $record->status,
                    'created_by' => $userId,
                ]);
            }
        }

        foreach (['site.logo', 'site.favicon', 'site.icon_192', 'site.apple_touch_icon', 'site.shortcut_icon'] as $key) {
            $record = ClinicContent::where('organization_id', $organization->id)
                ->whereNull('clinic_id')
                ->where('content_key', $key)
                ->first();
            $path = $record?->content['body'] ?? '';
            $managedPath = $this->importLegacyAsset($path, $organization, (int) $userId, $storedPaths, null);
            if ($record && $managedPath !== null && $managedPath !== $path) {
                $record->update(['content' => ['title' => '', 'body' => $managedPath]]);
                $record->revisions()->create([
                    'content' => $record->content,
                    'status' => $record->status,
                    'created_by' => $userId,
                ]);
            }
        }
    }

    private function importAssetValues(array $data, Organization $organization, int $userId, array &$storedPaths): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->importAssetValues($value, $organization, $userId, $storedPaths);

                continue;
            }

            if (! is_string($value) || ! preg_match('/(?:^|_)(?:image|photo|logo|favicon|icon_192|apple_touch_icon|shortcut_icon)(?:_|$)/i', (string) $key)
                || str_ends_with((string) $key, '_alt')
                || str_ends_with((string) $key, '_alt_text')) {
                continue;
            }

            $altKey = array_key_exists((string) $key.'_alt', $data)
                ? (string) $key.'_alt'
                : (str_ends_with((string) $key, '_image')
                    ? substr((string) $key, 0, -6).'_alt'
                    : (string) $key.'_alt');
            $altText = is_string($data[$altKey] ?? null) ? $data[$altKey] : null;
            $managedPath = $this->importLegacyAsset($value, $organization, $userId, $storedPaths, $altText);
            if ($managedPath !== null) {
                $data[$key] = $managedPath;
            }
        }

        return $data;
    }

    private function importLegacyAsset(
        string $sourcePath,
        Organization $organization,
        int $userId,
        array &$storedPaths,
        ?string $altText,
    ): ?string {
        if ($sourcePath === '' || str_starts_with($sourcePath, 'storage/')) {
            return null;
        }

        $isKnownImage = str_starts_with($sourcePath, 'images/')
            || in_array($sourcePath, ['favicon-32.png', 'favicon-192.png', 'apple-touch-icon.png', 'favicon.ico'], true);
        if (! $isKnownImage || str_contains($sourcePath, '..')) {
            return null;
        }

        $absolutePath = realpath(public_path($sourcePath));
        $publicRoot = realpath(public_path());
        if (! $absolutePath || ! $publicRoot || ! str_starts_with($absolutePath, $publicRoot.DIRECTORY_SEPARATOR) || ! is_file($absolutePath)) {
            return null;
        }

        $storagePath = 'cms/'.$organization->id.'/website/'.substr(sha1($sourcePath), 0, 12).'-'.basename($sourcePath);
        $existing = DB::table('cms_media')
            ->where('organization_id', $organization->id)
            ->whereNull('clinic_id')
            ->where('storage_path', $storagePath)
            ->first();
        if (! $existing || ! Storage::disk('public')->exists($storagePath)) {
            $contents = file_get_contents($absolutePath);
            if ($contents === false || ! Storage::disk('public')->put($storagePath, $contents)) {
                throw new \RuntimeException('Unable to import public website image ['.$sourcePath.'].');
            }
            $storedPaths[] = $storagePath;
        }
        if (! $existing) {
            DB::table('cms_media')->insert([
                'organization_id' => $organization->id,
                'clinic_id' => null,
                'storage_path' => $storagePath,
                'mime_type' => mime_content_type($absolutePath) ?: 'application/octet-stream',
                'size_bytes' => filesize($absolutePath) ?: 0,
                'alt_text' => $altText ?: ucwords(str_replace(['-', '_'], ' ', pathinfo($sourcePath, PATHINFO_FILENAME))),
                'caption' => ucwords(str_replace(['-', '_'], ' ', pathinfo($sourcePath, PATHINFO_FILENAME))),
                'uploaded_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return 'storage/'.$storagePath;
    }
}
