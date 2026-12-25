<?php
namespace App\Services\Providers;
use App\Contracts\OutboundProvider;
class MetaMessagingProvider implements OutboundProvider { public function isConfigured(): bool { return false; } public function sendApprovedTemplate(array $payload): never { throw new \RuntimeException('Meta messaging credentials are not configured.'); } }
