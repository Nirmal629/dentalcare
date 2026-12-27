<?php

namespace App\Console\Commands;

use App\Models\ClinicContent;
use App\Models\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeWebsiteGuides extends Command
{
    protected $signature = 'cms:normalize-guides {organization?}';

    protected $description = 'Add local routes and missing article fields to saved guide cards';

    public function handle(): int
    {
        $organizations = Organization::query()
            ->when($this->argument('organization'), fn ($query, $slug) => $query->where('slug', $slug))
            ->get();

        foreach ($organizations as $organization) {
            $record = ClinicContent::where('organization_id', $organization->id)
                ->whereNull('clinic_id')->where('content_key', 'site.homepage')->first();
            $homepage = data_get($record?->content, 'value');
            if (! $record || ! is_array($homepage) || ! is_array($homepage['guides'] ?? null)) {
                continue;
            }

            $changed = false;
            foreach ($homepage['guides'] as $index => $guide) {
                if (! is_array($guide)) {
                    continue;
                }
                $guideDefaults = collect(config('homepage.guides', []))->firstWhere('title', $guide['title'] ?? null);
                foreach (config('homepage.guides.0', []) as $field => $fieldDefault) {
                    if (! array_key_exists($field, $guide) || (($guide[$field] === '' || $guide[$field] === null) && $field !== 'url')) {
                        $guide[$field] = $fieldDefault;
                        $changed = true;
                    }
                }
                if (is_array($guideDefaults) && ! empty($guideDefaults['slug'])) {
                    $guide['slug'] = $guideDefaults['slug'];
                    $guide['body'] = $guide['body'] ?? $guideDefaults['body'];
                    $changed = true;
                } elseif (empty($guide['slug']) && ! empty($guide['url'])) {
                    $path = parse_url($guide['url'], PHP_URL_PATH);
                    $guide['slug'] = is_string($path) ? basename(trim($path, '/')) : '';
                    $changed = true;
                }
                if (! empty($guide['slug']) && preg_match('/^[a-z0-9-]+$/', $guide['slug'])) {
                    $guide['url'] = route('blog.guides.show', $guide['slug']);
                    $changed = true;
                }
                $homepage['guides'][$index] = $guide;
            }

            if ($changed) {
                DB::transaction(fn () => $record->update(['content' => ['value' => $homepage]]));
                $this->info("Normalized saved guides for {$organization->slug}.");
            }
        }

        return self::SUCCESS;
    }
}
