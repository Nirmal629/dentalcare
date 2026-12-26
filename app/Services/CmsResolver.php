<?php

namespace App\Services;

use App\Models\ClinicContent;
use App\Models\Organization;
use Illuminate\Support\Facades\Schema;
use UnexpectedValueException;

class CmsResolver
{
    public function resolve(?Organization $organization): array
    {
        $result = ['content' => [], 'theme' => [], 'branding' => [], 'visibility' => [], 'site_data' => []];

        if (! $organization || ! Schema::hasTable('clinic_content')) {
            return $result;
        }

        $siteDataKeys = [
            'site.homepage' => 'homepage',
            'site.pages' => 'pages',
            'site.clinic' => 'clinic',
            'site.navigation' => 'navigation',
            'site.copy' => 'copy',
        ];

        foreach (ClinicContent::where('organization_id', $organization->id)
            ->whereNull('clinic_id')
            ->where('status', 'published')
            ->get() as $row) {
            $value = data_get($row->content, 'body') ?: data_get($row->content, 'title');

            if (isset($siteDataKeys[$row->content_key])) {
                $json = data_get($row->content, 'value', $value);
                $decoded = is_array($json) ? $json : json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($decoded)) {
                    throw new UnexpectedValueException("CMS data [{$row->content_key}] must decode to an object or array.");
                }
                $result['site_data'][$siteDataKeys[$row->content_key]] = $decoded;
            } elseif (str_starts_with($row->content_key, 'theme.')) {
                $result['theme'][substr($row->content_key, 6)] = $value;
            } elseif (str_starts_with($row->content_key, 'visibility.')) {
                $flag = data_get($row->content, 'enabled', data_get($row->content, 'title', 'enabled'));
                $result['visibility'][substr($row->content_key, 11)] = ! in_array(strtolower((string) $flag), ['0', 'false', 'disabled', 'no'], true);
            } elseif (in_array($row->content_key, [
                'site.logo',
                'site.favicon',
                'site.icon_192',
                'site.apple_touch_icon',
                'site.shortcut_icon',
            ], true)) {
                $result['branding'][substr($row->content_key, 5)] = $value;
            } else {
                $result['content'][$row->content_key] = $value;
            }
        }

        return $result;
    }

    public static function merge(array $defaults, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (isset($defaults[$key]) && is_array($defaults[$key]) && is_array($value)
                && ! array_is_list($defaults[$key]) && ! array_is_list($value)) {
                $defaults[$key] = self::merge($defaults[$key], $value);
            } else {
                $defaults[$key] = $value;
            }
        }

        return $defaults;
    }
}
