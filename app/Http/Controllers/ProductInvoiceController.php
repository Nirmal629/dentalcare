<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\Product;
use App\Models\SecurityAuditLog;
use App\Services\BillDiscount;
use App\Services\PaymentDayGuard;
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
        $billingSummary = DB::table('product_invoices')->where('organization_id', $organization->id)->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))->selectRaw("SUM(CASE WHEN status='paid' THEN total_paise ELSE 0 END) as paid_total, SUM(CASE WHEN status='refunded' THEN total_paise ELSE 0 END) as credit_total, SUM(CASE WHEN status='paid' THEN tax_paise ELSE 0 END) as tax_total, COUNT(*) as invoice_count")->first();

        return response()->view('payments.products', compact('organization', 'visits', 'products', 'invoices', 'billingSummary'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'visit_id' => ['required', 'integer'], 'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'], 'received' => ['accepted'],
            'discount_points' => 'nullable|integer|between:0,1000000', 'cash_inr' => 'nullable|string|max:15', 'request_key' => ['required', 'uuid'],
        ]);
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $clinicId = AppointmentRequest::where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
            ->where('status', 'completed')->whereNotNull('patient_id')->whereKey($data['visit_id'])->value('clinic_id');
        abort_if($clinicId === null, 404);
        $reference = DB::transaction(function () use ($request, $organization, $clinic, $clinicId, $data): string {
            $guard = app(PaymentDayGuard::class);
            $postedAt = $guard->lockClinic($organization, $clinicId);
            $visit = AppointmentRequest::where('organization_id', $organization->id)
                ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
                ->where('clinic_id', $clinicId)
                ->where('status', 'completed')->whereNotNull('patient_id')
                ->whereKey($data['visit_id'])->lockForUpdate()->firstOrFail();
            $existing = DB::table('product_invoices')->where('organization_id', $organization->id)
                ->where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->appointment_request_id === $visit->id
                    && $existing->product_id === (int) $data['product_id']
                    && $existing->quantity === (int) $data['quantity']
                    && (int) $existing->discount_points === (int) request('discount_points', 0) && $existing->recorded_by === $request->user()->id, 409, 'This submission key was already used.');

                return $existing->reference;
            }
            $guard->assertOpen($organization, $clinicId, $postedAt);
            $product = Product::where('organization_id', $organization->id)->where('is_available', true)
                ->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            abort_unless($product->stock_quantity >= $data['quantity'], 422, 'Insufficient product stock.');
            $subtotal = $product->price_paise * $data['quantity'];
            $rate = max(0, min(2800, (int) data_get($organization->settings, 'billing.product_tax_rate_bps', 0)));
            $reference = (string) Str::uuid();
            $discount = BillDiscount::apply($organization, $visit, 'product', $subtotal, $reference);
            $subtotal -= $discount['discount_paise'];
            $tax = intdiv($subtotal * $rate + 5000, 10000);
            $total = $subtotal + $tax;
            abort_unless($total > 0 && $total <= 9999999999, 422);
            BillDiscount::confirm($total);
            $id = DB::table('product_invoices')->insertGetId([
                'organization_id' => $organization->id, 'clinic_id' => $visit->clinic_id,
                'patient_id' => $visit->patient_id, 'appointment_request_id' => $visit->id,
                'product_id' => $product->id, 'recorded_by' => $request->user()->id,
                'request_key' => $data['request_key'],
                'reference' => $reference, 'product_name' => $product->name, 'product_sku' => $product->sku,
                'quantity' => $data['quantity'], 'unit_paise' => $product->price_paise,
                ...$discount, 'subtotal_paise' => $subtotal, 'tax_paise' => $tax, 'tax_rate_bps' => $rate,
                'total_paise' => $total, 'channel' => 'cash',
                'account' => 'clinic:'.$visit->clinic_id.':cash', 'paid_at' => $postedAt,
            ]);
            DB::table('product_invoice_items')->insert(['organization_id' => $organization->id, 'product_invoice_id' => $id, 'product_id' => $product->id, 'product_name' => $product->name, 'product_sku' => $product->sku, 'quantity' => $data['quantity'], 'unit_paise' => $product->price_paise, 'total_paise' => $total, 'created_at' => now(), 'updated_at' => now()]);
            $product->decrement('stock_quantity', $data['quantity']);
            DB::table('product_stock_movements')->insert(['organization_id' => $organization->id, 'product_id' => $product->id, 'quantity_delta' => -$data['quantity'], 'reason' => 'product_sale', 'actor_user_id' => $request->user()->id, 'reference' => $reference, 'created_at' => now(), 'updated_at' => now()]);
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

    public function refund(Request $request, Organization $organization, string $reference)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $clinicId = DB::table('product_invoices')->where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
            ->where('reference', $reference)->value('clinic_id');
        abort_if($clinicId === null, 404);
        DB::transaction(function () use ($request, $organization, $reference, $clinic, $clinicId, $data) {
            $guard = app(PaymentDayGuard::class);
            $postedAt = $guard->lockClinic($organization, $clinicId);
            $invoice = DB::table('product_invoices')->where('organization_id', $organization->id)
                ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
                ->where('clinic_id', $clinicId)
                ->where('reference', $reference)->lockForUpdate()->firstOrFail();
            abort_unless($invoice->status === 'paid' && $invoice->channel === 'cash', 409);
            $guard->assertOpen($organization, $clinicId, $postedAt);
            BillDiscount::restore($invoice);
            $items = DB::table('product_invoice_items')->where('product_invoice_id', $invoice->id)
                ->where('organization_id', $organization->id)->orderBy('product_id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                $items->push($invoice); // Legacy invoices predate the line table.
            }
            foreach ($items as $item) {
                $product = Product::where('organization_id', $organization->id)->whereKey($item->product_id)
                    ->lockForUpdate()->firstOrFail();
                $product->increment('stock_quantity', $item->quantity);
                DB::table('product_stock_movements')->insert([
                    'organization_id' => $organization->id, 'product_id' => $product->id,
                    'quantity_delta' => $item->quantity, 'reason' => 'product_refund',
                    'actor_user_id' => $request->user()->id, 'reference' => $reference,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('product_invoices')->where('id', $invoice->id)->update([
                'status' => 'refunded', 'refunded_at' => $postedAt, 'refund_reason' => $data['reason'], 'updated_at' => now(),
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                'action' => 'product.invoice_refunded', 'subject_type' => 'ProductInvoice',
                'subject_id' => (string) $invoice->id, 'metadata' => ['reference' => $reference, 'reason' => $data['reason']],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', 'Product invoice refunded and stock restored.');
    }

    public function show(Request $request, Organization $organization, string $reference)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $invoice = DB::table('product_invoices')->where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))
            ->where('reference', $reference)->first();
        abort_unless($invoice, 404);
        $items = DB::table('product_invoice_items')->where('product_invoice_id', $invoice->id)->orderBy('id')->get();

        return response()->view('payments.product-receipt', compact('organization', 'invoice', 'items'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, Organization $organization)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $rows = DB::table('product_invoices')->where('organization_id', $organization->id)->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))->orderBy('paid_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Product', 'Quantity', 'Subtotal', 'Tax', 'Total', 'Status']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->reference, $row->paid_at, $row->product_name, $row->quantity, number_format($row->subtotal_paise / 100, 2), number_format($row->tax_paise / 100, 2), number_format($row->total_paise / 100, 2), $row->status]);
            }fclose($out);
        }, 'product-billing.csv', ['Content-Type' => 'text/csv']);
    }
}
