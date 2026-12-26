<?php
namespace App\Services;

use App\Models\PatientOrder;

class SandboxOrderGateway
{
    public function enabled(): bool
    {
        return app()->environment('local', 'testing');
    }

    public function capture(PatientOrder $order): string
    {
        abort_unless($this->enabled(),403);
        return 'sandbox-'.$order->reference;
    }

    public function refund(PatientOrder $order): void
    {
        abort_unless($this->enabled() && $order->payment_reference === 'sandbox-'.$order->reference,403);
    }
}
