<?php
namespace App\Http\Controllers;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SeoPipelineController {
 public function index(Organization $organization){return view('organization.seo',['organization'=>$organization,'keywords'=>DB::table('seo_keywords')->where('organization_id',$organization->id)->latest()->paginate(20),'signals'=>DB::table('seo_competitor_signals')->where('organization_id',$organization->id)->latest()->paginate(20,'signals')]);}
 public function keyword(Request $request,Organization $organization){$data=$request->validate(['keyword'=>'required|string|max:180','page'=>'nullable|url|max:2048','notes'=>'nullable|string|max:2000']);DB::table('seo_keywords')->insert(['organization_id'=>$organization->id,'keyword'=>trim($data['keyword']),'page'=>$data['page']??null,'notes'=>$data['notes']??null,'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);return back()->with('status','Keyword added.');}
 public function signal(Request $request,Organization $organization){$data=$request->validate(['competitor'=>'required|string|max:180','signal'=>'required|string|max:100','evidence'=>'required|string|max:4000','action'=>'nullable|string|max:200']);$id=DB::table('seo_competitor_signals')->insertGetId($data+['organization_id'=>$organization->id,'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);$this->audit($request,$organization,$id,'seo.signal_recorded',$data['competitor']);return back()->with('status','Competitor signal recorded for review.');}
 public function review(Request $request,Organization $organization,int $signal){$data=$request->validate(['status'=>'required|in:new,reviewed,action_planned,closed','action'=>'nullable|string|max:200']);$row=DB::table('seo_competitor_signals')->where('organization_id',$organization->id)->whereKey($signal)->firstOrFail();DB::table('seo_competitor_signals')->whereKey($row->id)->update($data+['updated_at'=>now()]);$this->audit($request,$organization,$row->id,'seo.signal_reviewed',$data['status']);return back()->with('status','SEO signal status updated.');}
 private function audit(Request $request,Organization $organization,int $id,string $action,string $value):void{SecurityAuditLog::create(['organization_id'=>$organization->id,'actor_user_id'=>$request->user()->id,'action'=>$action,'subject_type'=>'SeoCompetitorSignal','subject_id'=>(string)$id,'metadata'=>['value'=>$value],'ip_address'=>$request->ip()]);}
}
