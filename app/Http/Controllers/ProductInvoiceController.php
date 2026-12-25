<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\Product;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductInvoiceController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $visits = AppointmentRequest::where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
            ->where('status', 'completed')->whereNotNull('patient_id')->latest('id')->limit(50)->get();
        $products = Product::where('organization_id', $organization->id)->where('is_available', true)->orderBy('name')->get();
        $invoices = DB::table('product_invoices')->where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))->latest('id')->paginate(20);

        return response()->view('payments.products', compact('organization', 'visits', 'products', 'invoices'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'visit_id' => ['required', 'integer'], 'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'], 'received' => ['accepted'],
            'request_key' => ['required', 'uuid'],
        ]);
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $reference = DB::transaction(function () use ($request, $organization, $clinic, $data): string {
            $visit = AppointmentRequest::where('organization_id', $organization->id)
                ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
                ->where('status', 'completed')->whereNotNull('patient_id')
                ->whereKey($data['visit_id'])->lockForUpdate()->firstOrFail();
            $existing = DB::table('product_invoices')->where('organization_id', $organization->id)
                ->where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->appointment_request_id === $visit->id
                    && $existing->product_id === (int) $data['product_id']
                    && $existing->quantity === (int) $data['quantity']
                    && $existing->recorded_by === $request->user()->id, 409, 'This submission key was already used.');
                return $existing->reference;
            }
            $product = Product::where('organization_id', $organization->id)->where('is_available', true)
                ->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $total = $product->price_paise * $data['quantity'];
            abort_unless($total > 0 && $total <= 9999999999, 422);
            $reference = (string) Str::uuid();
            $id = DB::table('product_invoices')->insertGetId([
                'organization_id' => $organization->id, 'clinic_id' => $visit->clinic_id,
                'patient_id' => $visit->patient_id, 'appointment_request_id' => $visit->id,
                'product_id' => $product->id, 'recorded_by' => $request->user()->id,
                'request_key' => $data['request_key'],
                'reference' => $reference, 'product_name' => $product->name, 'product_sku' => $product->sku,
                'quantity' => $data['quantity'], 'unit_paise' => $product->price_paise,
                'total_paise' => $total, 'channel' => 'cash',
                'account' => 'clinic:'.$visit->clinic_id.':cash', 'paid_at' => now('UTC'),
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                'action' => 'product.invoice_paid', 'subject_type' => 'ProductInvoice',
                'subject_id' => (string) $id,
                'metadata' => ['reference' => $reference, 'total_paise' => $total],
                'ip_address' => $request->ip(),
            ]);
            return $reference;
        }, 3);

        return redirect()->route('product-invoices.show', [$organization->slug, $reference]);
    }

    public function show(Request $request, Organization $organization, string $reference)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $invoice = DB::table('product_invoices')->where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
            ->where('reference', $reference)->first();
        abort_unless($invoice, 404);

        return response()->view('payments.product-receipt', compact('organization', 'invoice'))
            ->header('Cache-Control', 'private, no-store');
    }
}
