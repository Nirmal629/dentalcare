<?php

namespace App\Services;

class WebsiteGuideResolver
{
    public function resolve(array $guides): array
    {
        $defaults = collect(config('homepage.guides', []))->keyBy('slug');

        return collect($guides)->map(function (array $guide) use ($defaults): array {
            $default = $defaults->first(fn (array $candidate) => ($candidate['title'] ?? null) === ($guide['title'] ?? null));
            $slug = $guide['slug'] ?? null;
            if ((! is_string($slug) || $slug === '') && ! empty($guide['url'])) {
                $path = parse_url($guide['url'], PHP_URL_PATH);
                $slug = is_string($path) ? trim($path, '/') : null;
                $slug = is_string($slug) ? basename($slug) : null;
            }

            if (! is_string($slug) || ! preg_match('/^[a-z0-9-]+$/', $slug)) {
                $slug = $default['slug'] ?? null;
            }

            $guide['slug'] = is_string($slug) ? $slug : '';
            $guide['body'] = $guide['body'] ?? data_get($default, 'body', $guide['description'] ?? '');
            $guide['url'] = $guide['slug'] !== '' ? route('blog.guides.show', $guide['slug']) : route('blog');

            return $guide;
        })->all();
    }
}
