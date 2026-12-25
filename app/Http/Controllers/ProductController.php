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

        return response()->view('organization.products', [
            'organization' => $organization,
            'total' => $total,
            'visible' => $visible,
            'products' => $products,
            'canManage' => $request->user()->hasPermissionInOrganization('products.manage', $organization->id),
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
