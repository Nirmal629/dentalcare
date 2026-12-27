<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\PatientOrder;
use App\Models\Product;
use App\Models\SecurityAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckout
{
    public function __construct(
        public SandboxOrderGateway $gateway,
        private IntegrationManager $integrations,
    ) {}

    public function paymentSimulationEnabledFor(Organization $organization, Clinic $clinic): bool
    {
        return $this->gateway->enabled()
            && $this->integrations->simulationEnabledFor($organization, 'razorpay', $clinic);
    }

    public function quote(Organization $organization, array $cart, bool $lock = false): array
    {
        $items = [];
        $subtotal = 0;
        $products = Product::whereOrganizationId($organization->id)
            ->whereIn('id', array_keys($cart))
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get();

        foreach ($products as $product) {
            $quantity = $cart[$product->id];
            if (
                ! $product->is_available
                || $product->stock_quantity < $quantity
                || $quantity < 1
                || $quantity > 100
                || $product->price_paise < 1
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Check availability and quantity for '.$product->name,
                ]);
            }

            $lineTotal = $quantity * $product->price_paise;
            $subtotal += $lineTotal;
            $items[] = [
                'organization_id' => $organization->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'quantity' => $quantity,
                'unit_paise' => $product->price_paise,
                'total_paise' => $lineTotal,
            ];
        }

        abort_unless(count($items) === count($cart), 404);
        $rate = (int) data_get($organization->settings, 'billing.product_tax_rate_bps', 0);
        abort_unless($rate >= 0 && $rate <= 2800 && $subtotal <= 9999999999, 422);
        $tax = intdiv($subtotal * $rate + 5000, 10000);
        abort_if($subtotal + $tax > 9999999999, 422);

        return [
            $items,
            [
                'subtotal_paise' => $subtotal,
                'tax_paise' => $tax,
                'tax_rate_bps' => $rate,
                'total_paise' => $subtotal + $tax,
            ],
        ];
    }

    public function place(Organization $organization, Patient $patient, array $cart, string $key, ?array $review): PatientOrder
    {
        return DB::transaction(function () use ($organization, $patient, $cart, $key, $review): PatientOrder {
            Patient::whereKey($patient->id)
                ->wherePortalUserId(auth()->id())
                ->whereStatus('active')
                ->whereClinicId($patient->clinic_id)
                ->lockForUpdate()
                ->firstOrFail();

            $identity = [
                'organization_id' => $organization->id,
                'patient_id' => $patient->id,
                'clinic_id' => $patient->clinic_id,
                'checkout_key' => $key,
            ];
            if ($order = PatientOrder::where($identity)->first()) {
                abort_if($cart && $order->items->pluck('quantity', 'product_id')->all() != $cart, 409);

                return $order;
            }

            abort_unless($cart, 422);
            [$items, $amounts] = $this->quote($organization, $cart, true);
            if ($review !== null && $review !== [$items, $amounts]) {
                throw ValidationException::withMessages([
                    'cart' => 'Prices changed. Review your cart again.',
                ]);
            }

            $order = PatientOrder::create($identity + $amounts + [
                'reference' => (string) Str::uuid(),
                'reserved_until' => now()->addMinutes(30),
            ]);
            $order->items()->createMany($items);
            $this->record($order, 'reserved', -1);
            $this->simulateCommerceSync($organization, $patient, 'product_order_created');

            return $order->refresh();
        }, 3);
    }

    public function transition(int $id, string $action): PatientOrder
    {
        return DB::transaction(function () use ($id, $action): PatientOrder {
            $order = PatientOrder::lockForUpdate()->findOrFail($id);
            $organization = Organization::findOrFail($order->organization_id);
            $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($order->clinic_id);
            $patient = Patient::whereOrganizationId($organization->id)
                ->whereClinicId($clinic->id)
                ->findOrFail($order->patient_id);
            $stockDelta = 1;

            if ($action === 'refund') {
                abort_unless(in_array($order->status, ['paid', 'simulated_paid'], true), 409);
                abort_unless($this->paymentSimulationEnabledFor($organization, $clinic), 403);

                $attempt = (int) $order->refund_attempts + 1;
                $simulation = $this->simulationOutcome($organization, $clinic, $attempt);
                $execution = $this->integrations->simulateOperation(
                    $organization,
                    'razorpay',
                    $clinic,
                    'product_order_refund',
                    $simulation['outcome'],
                    auth()->user(),
                    request()->ip(),
                    $attempt,
                );
                $order->refund_attempts = $attempt;

                if ($execution->status !== 'simulated') {
                    $paymentStatus = match ($execution->status) {
                        'pending' => 'simulated_refund_pending',
                        default => $simulation['retryable'] ? 'refund_retryable' : 'simulated_refund_failed',
                    };
                    $order->payment_status = $paymentStatus;
                    $order->save();
                    $this->record($order, 'refund_'.$execution->status, 0);

                    return $order;
                }

                $this->gateway->refund($order);
                $order->update([
                    'status' => 'simulated_refunded',
                    'payment_status' => 'simulated_refunded',
                    'refunded_at' => null,
                    'credit_number' => (string) Str::uuid(),
                    'refund_reason' => 'Simulated reversal',
                    'refund_attempts' => $attempt,
                ]);
                $action = 'refund_simulated';
            } else {
                abort_unless($order->status === 'pending' && $order->reserved_until, 409);
                if ($order->reserved_until->isPast()) {
                    $action = 'expired';
                } elseif ($action === 'pay') {
                    abort_unless($this->paymentSimulationEnabledFor($organization, $clinic), 403);
                    $stockDelta = 0;
                    $attempt = (int) $order->payment_attempts + 1;
                    $simulation = $this->simulationOutcome($organization, $clinic, $attempt);
                    $execution = $this->integrations->simulateOperation(
                        $organization,
                        'razorpay',
                        $clinic,
                        'product_order_payment',
                        $simulation['outcome'],
                        auth()->user(),
                        request()->ip(),
                        $attempt,
                    );
                    $order->payment_attempts = $attempt;

                    if ($execution->status !== 'simulated') {
                        $order->payment_status = match ($execution->status) {
                            'pending' => 'pending',
                            default => $simulation['retryable'] ? 'retryable_failure' : 'failed',
                        };
                        $order->save();
                        $this->record($order, 'payment_'.$execution->status, 0);

                        return $order;
                    }

                    $order->update([
                        'status' => 'simulated_paid',
                        'payment_status' => 'simulated',
                        'paid_at' => null,
                        'invoice_number' => (string) Str::uuid(),
                        'payment_reference' => $this->gateway->capture($order),
                        'payment_attempts' => $attempt,
                    ]);
                    $action = 'payment_simulated';
                } else {
                    abort_unless($action === 'cancel', 409);
                    $action = 'cancelled';
                }

                if ($stockDelta) {
                    $order->update(['status' => $action]);
                }
            }

            $this->record($order, $action, $stockDelta);
            $this->simulateCommerceSync($organization, $patient, 'product_order_status_updated');

            return $order;
        }, 3);
    }

    private function simulationOutcome(Organization $organization, Clinic $clinic, int $attempt): array
    {
        $scenario = $this->integrations->simulationScenarioFor($organization, 'razorpay', $clinic);

        return [
            'outcome' => $scenario === 'retry' ? ($attempt > 1 ? 'success' : 'failure') : $scenario,
            'retryable' => $scenario === 'retry' && $attempt === 1,
        ];
    }

    private function simulateCommerceSync(Organization $organization, Patient $patient, string $operation): void
    {
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($patient->clinic_id);
        if (! $this->integrations->simulationEnabledFor($organization, 'ecommerce', $clinic)) {
            return;
        }

        $this->integrations->simulateOperation(
            $organization,
            'ecommerce',
            $clinic,
            $operation,
            'success',
            auth()->user(),
            request()->ip(),
        );
    }

    private function record(PatientOrder $order, string $action, int $stockDelta): void
    {
        if ($stockDelta) {
            foreach ($order->items()->orderBy('product_id')->get() as $item) {
                $change = $stockDelta * $item->quantity;
                $product = Product::whereOrganizationId($order->organization_id)
                    ->lockForUpdate()
                    ->findOrFail($item->product_id);
                $product->increment('stock_quantity', $change);
                DB::table('product_stock_movements')->insert([
                    'organization_id' => $order->organization_id,
                    'product_id' => $product->id,
                    'quantity_delta' => $change,
                    'actor_user_id' => auth()->id(),
                    'reason' => 'order_'.$action,
                    'reference' => $order->reference,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        SecurityAuditLog::create([
            'organization_id' => $order->organization_id,
            'actor_user_id' => auth()->id(),
            'action' => 'order.'.$action,
            'subject_type' => 'PatientOrder',
            'subject_id' => (string) $order->id,
            'metadata' => [
                'reference' => $order->reference,
                'total_paise' => $order->total_paise,
            ],
        ]);
    }
}
