<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use App\Models\Organization; use App\Models\CmsReview; use App\Services\CmsResolver;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $homepage=config('homepage');$reviews=collect();$cmsEmpty=false;try{$siteOrganization=Organization::forWebsite(request()->getHost());$resolved=app(CmsResolver::class)->resolve($siteOrganization);$cmsEmpty=(bool)$siteOrganization && empty($resolved['content']);if($siteOrganization)$reviews=CmsReview::where('organization_id',$siteOrganization->id)->where('moderation_status','approved')->where('publication_status','published')->orderBy('sort_order')->latest('reviewed_on')->limit(12)->get();}catch(\Throwable){$resolved=['content'=>[],'branding'=>[],'theme'=>[]];}$resolved['branding']=array_merge(['logo'=>null,'favicon'=>null],$resolved['branding']??[]);foreach(['hero_title','hero_description'] as $field){if(isset($resolved['content']['home.'.$field]))$homepage[$field]=$resolved['content']['home.'.$field];}
        return view('home', [
            'clinic' => config('clinic'),
            'homepage' => $homepage,
            'branding' => $resolved['branding'], 'theme' => $resolved['theme'], 'cmsVisibility' => $resolved['visibility'] ?? [], 'reviews' => $reviews, 'cmsEmpty' => $cmsEmpty,
        ]);
    }
}
