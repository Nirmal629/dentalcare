<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Product;
use App\Services\CmsResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicProductController extends Controller
{
    public function __invoke(Request $request)
    {
        $organization = Schema::hasTable('organizations') ? Organization::forWebsite($request->getHost()) : null;
        $resolved = app(CmsResolver::class)->resolve($organization);
        $homepage = CmsResolver::merge(config('homepage', []), $resolved['site_data']['homepage'] ?? []);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        $clinic = CmsResolver::merge(config('clinic', []), $resolved['site_data']['clinic'] ?? []);
        $navigation = CmsResolver::merge(config('site.navigation', []), $resolved['site_data']['navigation'] ?? []);
        $siteCopy = CmsResolver::merge(config('sitecopy', []), $resolved['site_data']['copy'] ?? []);
        $products = $organization && Schema::hasTable('products')
            ? Product::where('organization_id', $organization->id)->where('is_available', true)
                ->orderBy('name')->paginate(12)
            : collect();

        return view('pages.products', [
            'clinic' => $clinic,
            'homepage' => $homepage,
            'pages' => $pages,
            'navigation' => $navigation,
            'siteCopy' => $siteCopy,
            'branding' => array_merge(['logo' => 'images/endocare-logo.svg', 'favicon' => 'favicon.svg'], $resolved['branding'] ?? []),
            'theme' => $resolved['theme'] ?? [],
            'page' => [
                'seo' => data_get($pages, 'products_page.seo', [
                    'title' => 'Our Products | '.($organization?->name ?? $clinic['name']),
                    'description' => 'Explore dental care products available from our clinic.',
                ]),
                'hero_title' => data_get($pages, 'products_page.hero_title', 'Our Products'),
                'hero_description' => data_get($pages, 'products_page.hero_description', 'Explore products currently available from our clinic.'),
            ],
            'organization' => $organization,
            'products' => $products,
        ]);
    }
}
