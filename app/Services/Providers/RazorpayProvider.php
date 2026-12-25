<?php
namespace App\Services\Providers;
use App\Contracts\OutboundProvider;
class RazorpayProvider implements OutboundProvider { public function isConfigured(): bool { return false; } public function createPaymentLink(array $payload): never { throw new \RuntimeException('Razorpay credentials are not configured.'); } }
