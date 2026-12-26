<?php
namespace App\Http\Controllers;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PaymentClosingController extends Controller
{
    public function close(Request $request, Organization $organization)
    {
        $data=$request->validate(['clinic_id'=>'required|integer','closing_date'=>'required|date_format:Y-m-d|before_or_equal:today']);
        $membership=$organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_if($membership->clinic_id && (int)$membership->clinic_id !== (int)$data['clinic_id'],404);
        $day=\Carbon\CarbonImmutable::parse($data['closing_date'],$organization->settings['billing_timezone']??config('app.timezone'))->startOfDay();
        $result=DB::transaction(function() use($organization,$request,$data,$day){
            $clinic=$organization->clinics()->lockForUpdate()->findOrFail($data['clinic_id']);
            $identity=['clinic_id'=>$clinic->id,'closing_date'=>$data['closing_date']];
            abort_if(DB::table('payment_day_closings')->where($identity)->exists(),409,'This payment day is already closed.');
            $scope=['organization_id'=>$organization->id,'clinic_id'=>$clinic->id];
            $during=fn($query,$column)=>$query->where($column,'>=',$day->utc())->where($column,'<',$day->addDay()->utc());
            $visits=$during(DB::table('visit_payments')->where($scope),'paid_at');
            $cash=(int)(clone $visits)->where('channel','cash')->sum('amount_paise');
            $gateway=(int)$visits->where('channel','!=','cash')->sum('amount_paise');
            $invoices=DB::table('product_invoices')->where($scope);
            $sales=(int)$during(clone $invoices,'paid_at')->sum('total_paise');
            $credits=(int)$during($invoices,'refunded_at')->sum('total_paise');
            $net=$cash+$gateway+$sales-$credits;
            DB::table('payment_day_closings')->insert($identity+[
                'organization_id'=>$organization->id,'cash_paise'=>$cash,'gateway_paise'=>$gateway,
                'product_paise'=>$sales,'refund_paise'=>$credits,'combined_paise'=>$net,
                'closed_by'=>$request->user()->id,'closed_at'=>now(),
            ]);
            return $net;
        },3);
        return back()->with('status','Payment day closed. Total INR '.number_format($result/100,2));
    }
}
