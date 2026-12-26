<?php
namespace App\Services;

use App\Models\{Patient,PatientOrder,Product,SecurityAuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckout
{
    public function __construct(public SandboxOrderGateway $gateway) {}

    public function quote($org,array $cart,bool $lock=false): array
    {
        $items=[];
        $subtotal=0;
        $products=Product::whereOrganizationId($org->id)->whereIn('id',array_keys($cart))
            ->orderBy('id')->when($lock,fn($q)=>$q->lockForUpdate())->get();
        foreach($products as $product){
            $qty=$cart[$product->id];
            if(!$product->is_available || $product->stock_quantity<$qty || $qty<1 || $qty>100 || $product->price_paise<1){
                throw ValidationException::withMessages(['cart'=>'Check availability and quantity for '.$product->name]);
            }
            $line=$qty*$product->price_paise;
            $subtotal+=$line;
            $items[]=['organization_id'=>$org->id,'product_id'=>$product->id,'product_name'=>$product->name,
                'product_sku'=>$product->sku,'quantity'=>$qty,'unit_paise'=>$product->price_paise,'total_paise'=>$line];
        }
        abort_unless(count($items)===count($cart),404);
        $rate=(int)data_get($org->settings,'billing.product_tax_rate_bps',0);
        abort_unless($rate>=0 && $rate<=2800 && $subtotal<=9999999999,422);
        $tax=intdiv($subtotal*$rate+5000,10000);
        abort_if($subtotal+$tax>9999999999,422);
        return [$items,['subtotal_paise'=>$subtotal,'tax_paise'=>$tax,'tax_rate_bps'=>$rate,'total_paise'=>$subtotal+$tax]];
    }

    public function place($org,Patient $patient,array $cart,string $key,?array $review): PatientOrder
    {
        return DB::transaction(function()use($org,$patient,$cart,$key,$review){
            Patient::whereKey($patient->id)->wherePortalUserId(auth()->id())->whereStatus('active')
                ->whereClinicId($patient->clinic_id)->lockForUpdate()->firstOrFail();
            $identity=['organization_id'=>$org->id,'patient_id'=>$patient->id,'clinic_id'=>$patient->clinic_id,'checkout_key'=>$key];
            if($order=PatientOrder::where($identity)->first()){
                abort_if($cart && $order->items->pluck('quantity','product_id')->all()!=$cart,409);
                return $order;
            }
            abort_unless($cart,422);
            [$items,$amounts]=$this->quote($org,$cart,true);
            if($review!==null && $review!==[$items,$amounts]){
                throw ValidationException::withMessages(['cart'=>'Prices changed. Review your cart again.']);
            }
            $order=PatientOrder::create($identity+$amounts+['reference'=>(string)Str::uuid(),'reserved_until'=>now()->addMinutes(30)]);
            $order->items()->createMany($items);
            $this->record($order,'reserved',-1);
            return $order->refresh();
        },3);
    }

    public function transition(int $id,string $action): PatientOrder
    {
        return DB::transaction(function()use($id,$action){
            $order=PatientOrder::lockForUpdate()->findOrFail($id);
            $delta=1;
            if($action==='refund'){
                abort_unless($order->status==='paid',409);
                $this->gateway->refund($order);
                $order->update(['status'=>'refunded','payment_status'=>'refunded','refunded_at'=>now(),
                    'credit_number'=>(string)Str::uuid(),'refund_reason'=>'Sandbox reversal']);
            }else{
                abort_unless($order->status==='pending' && $order->reserved_until,409);
                if($order->reserved_until->isPast()){
                    $action='expired';
                }elseif($action==='pay'){
                    $delta=0;
                    $order->update(['status'=>'paid','payment_status'=>'paid','paid_at'=>now(),
                        'invoice_number'=>(string)Str::uuid(),'payment_reference'=>$this->gateway->capture($order)]);
                }else{
                    abort_unless($action==='cancel',409);
                    $action='cancelled';
                }
                if($delta) $order->update(['status'=>$action]);
            }
            $this->record($order,$action,$delta);
            return $order;
        },3);
    }

    private function record(PatientOrder $order,string $action,int $delta): void
    {
        if($delta){
            foreach($order->items()->orderBy('product_id')->get() as $item){
                $change=$delta*$item->quantity;
                $product=Product::whereOrganizationId($order->organization_id)->lockForUpdate()->findOrFail($item->product_id);
                $product->increment('stock_quantity',$change);
                DB::table('product_stock_movements')->insert(['organization_id'=>$order->organization_id,
                    'product_id'=>$product->id,'quantity_delta'=>$change,'actor_user_id'=>auth()->id(),
                    'reason'=>'order_'.$action,'reference'=>$order->reference,'created_at'=>now(),'updated_at'=>now()]);
            }
        }
        SecurityAuditLog::create(['organization_id'=>$order->organization_id,'actor_user_id'=>auth()->id(),
            'action'=>'order.'.$action,'subject_type'=>'PatientOrder','subject_id'=>(string)$order->id,
            'metadata'=>['reference'=>$order->reference,'total_paise'=>$order->total_paise]]);
    }
}
