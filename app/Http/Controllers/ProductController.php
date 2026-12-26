<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Product;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function suppliers(Request $request, Organization $organization)
    {
        $suppliers = DB::table('suppliers')->where('organization_id',$organization->id)->orderBy('name')->paginate(25);
        return view('organization.products-suppliers', compact('organization','suppliers'));
    }

    public function purchases(Request $request, Organization $organization)
    {
        $purchases = DB::table('purchase_receipts')->join('suppliers','suppliers.id','=','purchase_receipts.supplier_id')->join('products','products.id','=','purchase_receipts.product_id')->where('purchase_receipts.organization_id',$organization->id)->select('purchase_receipts.*','suppliers.name as supplier_name','products.name as product_name')->latest('purchase_receipts.id')->paginate(25);
        return view('organization.products-purchases', compact('organization','purchases'));
    }

    public function stock(Request $request, Organization $organization)
    {
        $movements=DB::table('product_stock_movements')->join('products','products.id','=','product_stock_movements.product_id')->where('product_stock_movements.organization_id',$organization->id)->select('product_stock_movements.*','products.name as product_name','products.sku')->latest('product_stock_movements.id')->paginate(25);
        $pendingCounts=DB::table('stock_counts')->join('products','products.id','=','stock_counts.product_id')->where('stock_counts.organization_id',$organization->id)->where('stock_counts.status','pending')->select('stock_counts.*','products.name as product_name','products.sku')->latest('stock_counts.id')->get();
        return view('organization.products-stock', compact('organization','movements','pendingCounts'));
    }
    public function index(Request $request, Organization $organization)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'availability' => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'in:20,50,100'], 'stock' => ['nullable', 'in:low'],
            'page' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ]);
        $catalogue = Product::where('organization_id', $organization->id);
        $total = (clone $catalogue)->count();
        $visible = (clone $catalogue)->where('is_available', true)->count();
        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $catalogue->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }
        if (isset($filters['availability'])) {
            $catalogue->where('is_available', (int) $filters['availability']);
        }
        if (($filters['stock'] ?? null) === 'low') $catalogue->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        $products = $catalogue->orderBy('name')->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)->appends($request->only('q', 'availability', 'per_page'));
        $movements = ($filters['stock'] ?? null) === 'low' ? collect() : DB::table('product_stock_movements')->join('products','products.id','=','product_stock_movements.product_id')->where('product_stock_movements.organization_id',$organization->id)->select('product_stock_movements.*','products.name as product_name','products.sku')->latest('product_stock_movements.id')->limit(25)->get();
        $pendingCounts = DB::table('stock_counts')->join('products','products.id','=','stock_counts.product_id')->where('stock_counts.organization_id',$organization->id)->where('stock_counts.status','pending')->select('stock_counts.*','products.name as product_name','products.sku')->latest('stock_counts.id')->get();
        $suppliers = DB::table('suppliers')->where('organization_id',$organization->id)->orderBy('name')->get();
        $purchases = DB::table('purchase_receipts')->join('suppliers','suppliers.id','=','purchase_receipts.supplier_id')->join('products','products.id','=','purchase_receipts.product_id')->where('purchase_receipts.organization_id',$organization->id)->select('purchase_receipts.*','suppliers.name as supplier_name','products.name as product_name')->latest('purchase_receipts.id')->limit(25)->get();

        return response()->view('organization.products', [
            'organization' => $organization,
            'total' => $total,
            'visible' => $visible,
            'products' => $products,
            'canManage' => $request->user()->hasPermissionInOrganization('products.manage', $organization->id),
            'movements' => $movements,
            'pendingCounts' => $pendingCounts,
            'suppliers' => $suppliers, 'purchases' => $purchases,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $this->validated($request, $organization);
        DB::transaction(function () use ($request, $organization, $data): void {
            $product = Product::create($data + ['organization_id' => $organization->id]);
            $this->audit($request, $organization, $product, 'product.created');
        });

        return back()->with('status', 'Product added.');
    }

    public function adjustStock(Request $request, Organization $organization, int $product)
    {
        $data=$request->validate(['quantity_delta'=>'required|integer|min:-10000|max:10000','reason'=>'required|string|max:80']);
        DB::transaction(function() use($request,$organization,$product,$data){$locked=Product::where('organization_id',$organization->id)->whereKey($product)->lockForUpdate()->firstOrFail();$next=$locked->stock_quantity+$data['quantity_delta'];abort_unless($next>=0,422,'Stock cannot be negative.');$locked->update(['stock_quantity'=>$next]);DB::table('product_stock_movements')->insert(['organization_id'=>$organization->id,'product_id'=>$locked->id,'quantity_delta'=>$data['quantity_delta'],'reason'=>$data['reason'],'actor_user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);});
        return back()->with('status','Stock adjusted.');
    }

    public function purchase(Request $request, Organization $organization)
    {
        $data = $request->validate(['supplier'=>'required|string|max:160','product_id'=>'required|integer','quantity'=>'required|integer|min:1|max:100000','unit_cost'=>'required|numeric|min:0.01|max:99999999']);
        [$whole,$fraction]=array_pad(explode('.',(string)$data['unit_cost']),2,''); $cost=(int)$whole*100+(int)str_pad($fraction,2,'0');
        DB::transaction(function() use($request,$organization,$data,$cost){$product=Product::where('organization_id',$organization->id)->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();$supplier=DB::table('suppliers')->where('organization_id',$organization->id)->where('name',$data['supplier'])->first();$supplierId=$supplier?->id;if(!$supplierId)$supplierId=DB::table('suppliers')->insertGetId(['organization_id'=>$organization->id,'name'=>$data['supplier'],'created_at'=>now(),'updated_at'=>now()]);$total=$cost*$data['quantity'];DB::table('purchase_receipts')->insert(['organization_id'=>$organization->id,'supplier_id'=>$supplierId,'product_id'=>$product->id,'quantity'=>$data['quantity'],'unit_cost_paise'=>$cost,'total_paise'=>$total,'recorded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);$product->increment('stock_quantity',$data['quantity']);DB::table('product_stock_movements')->insert(['organization_id'=>$organization->id,'product_id'=>$product->id,'quantity_delta'=>$data['quantity'],'reason'=>'purchase receipt','actor_user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);});
        return back()->with('status','Purchase receipt recorded and stock increased.');
    }

    public function count(Request $request, Organization $organization)
    {
        $data=$request->validate(['product_id'=>'required|integer','counted_quantity'=>'required|integer|min:0|max:100000']);
        $product=Product::where('organization_id',$organization->id)->findOrFail($data['product_id']);
        DB::table('stock_counts')->insert(['organization_id'=>$organization->id,'product_id'=>$product->id,'system_quantity'=>$product->stock_quantity,'counted_quantity'=>$data['counted_quantity'],'counted_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Stock count submitted for approval.');
    }

    public function approveCount(Request $request, Organization $organization, int $count)
    {
        DB::transaction(function() use($request,$organization,$count){$record=DB::table('stock_counts')->where('organization_id',$organization->id)->where('status','pending')->whereKey($count)->lockForUpdate()->firstOrFail();$product=Product::where('organization_id',$organization->id)->whereKey($record->product_id)->lockForUpdate()->firstOrFail();$delta=(int)$record->counted_quantity-(int)$product->stock_quantity;$product->update(['stock_quantity'=>$record->counted_quantity]);if($delta!==0)DB::table('product_stock_movements')->insert(['organization_id'=>$organization->id,'product_id'=>$product->id,'quantity_delta'=>$delta,'reason'=>'approved stock count','actor_user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);DB::table('stock_counts')->whereKey($record->id)->update(['status'=>'approved','approved_by'=>$request->user()->id,'approved_at'=>now(),'updated_at'=>now()]);});
        return back()->with('status','Stock count approved and variance applied.');
    }

    public function wastage(Request $request, Organization $organization)
    {
        $data=$request->validate(['product_id'=>'required|integer','quantity'=>'required|integer|min:1|max:100000','reason'=>'required|string|max:200']);
        DB::transaction(function()use($request,$organization,$data){$product=Product::where('organization_id',$organization->id)->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();abort_if($product->stock_quantity < $data['quantity'],422,'Wastage cannot exceed current stock.');$product->decrement('stock_quantity',$data['quantity']);DB::table('stock_wastage')->insert(['organization_id'=>$organization->id,'product_id'=>$product->id,'quantity'=>$data['quantity'],'reason'=>$data['reason'],'recorded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);DB::table('product_stock_movements')->insert(['organization_id'=>$organization->id,'product_id'=>$product->id,'quantity_delta'=>-$data['quantity'],'reason'=>'wastage: '.$data['reason'],'actor_user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);});
        return back()->with('status','Wastage recorded and stock reduced.');
    }

    public function update(Request $request, Organization $organization, int $product)
    {
        $record = Product::where('organization_id', $organization->id)->findOrFail($product);
        $data = $this->validated($request, $organization, $record);
        DB::transaction(function () use ($request, $organization, $record, $data): void {
            $locked = Product::where('organization_id', $organization->id)->lockForUpdate()->findOrFail($record->id);
            $locked->update($data);
            $this->audit($request, $organization, $locked, 'product.updated');
        });

        return back()->with('status', 'Product updated.');
    }

    private function validated(Request $request, Organization $organization, ?Product $product = null): array
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/D',
                Rule::unique('products')->where('organization_id', $organization->id)->ignore($product?->id)],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'string', 'regex:/^(0|[1-9][0-9]{0,7})(\.[0-9]{1,2})?$/D'],
            'is_available' => ['required', 'boolean'],
        ]);
        [$whole, $fraction] = array_pad(explode('.', $data['price']), 2, '');
        $data['price_paise'] = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        unset($data['price']);
        if ($data['price_paise'] < 1) {
            throw ValidationException::withMessages(['price' => 'Enter a price greater than zero.']);
        }

        return $data;
    }

    private function audit(Request $request, Organization $organization, Product $product, string $action): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
            'action' => $action, 'subject_type' => 'Product', 'subject_id' => (string) $product->id,
            'metadata' => ['sku' => $product->sku, 'price_paise' => $product->price_paise],
            'ip_address' => $request->ip(),
        ]);
    }
}
