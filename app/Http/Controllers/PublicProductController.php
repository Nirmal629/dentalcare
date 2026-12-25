<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicProductController extends Controller
{
    public function __invoke(Request $request)
    {
        $organization = Schema::hasTable('organizations') ? Organization::forWebsite($request->getHost()) : null;
        $products = $organization && Schema::hasTable('products')
            ? Product::where('organization_id', $organization->id)->where('is_available', true)
                ->orderBy('name')->paginate(12)
            : collect();

        return view('pages.products', [
            'clinic' => config('clinic'),
            'homepage' => config('homepage'),
            'page' => [
                'seo' => [
                    'title' => 'Our Products | '.($organization?->name ?? config('clinic.name')),
                    'description' => 'Explore dental care products available from our clinic.',
                ],
            ],
            'organization' => $organization,
            'products' => $products,
        ]);
    }
}
