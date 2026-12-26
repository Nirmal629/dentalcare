<?php
namespace App\Http\Controllers;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use App\Models\Organization;
use App\Services\CmsResolver;
class PublicSeoController extends Controller
{
    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nDisallow: /workspace/\nDisallow: /patient/\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type'=>'text/plain; charset=UTF-8']);
    }
    public function sitemap(): Response
    {
        $resolved = app(CmsResolver::class)->resolve(Organization::forWebsite(request()->getHost()));
        $visibility = $resolved['visibility'] ?? [];
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        $urls=[];
        foreach ([['home', route('home')], ['about', route('about')], ['services', route('services')], ['gallery', route('gallery')], ['locations', route('locations')], ['blog', route('blog')], ['contact', route('contact')]] as [$key,$url]) if ($visibility[$key] ?? true) $urls[]=$url;
        foreach(array_keys($pages['services'] ?? []) as $slug) if ($visibility['service.'.$slug] ?? true) $urls[]=route('service.show',['slug'=>$slug]);
        foreach(array_keys($pages['locations'] ?? []) as $slug) if ($visibility['location.'.$slug] ?? true) $urls[]=route('location.show',['slug'=>$slug]);
        $xml='<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach(array_unique($urls) as $url)$xml.='<url><loc>'.e($url).'</loc></url>';
        return response($xml.'</urlset>',200,['Content-Type'=>'application/xml; charset=UTF-8']);
    }
}
