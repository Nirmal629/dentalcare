<?php
namespace App\Services\Providers;
use App\Contracts\OutboundProvider;
class InstagramProvider implements OutboundProvider { public function isConfigured(): bool { return false; } public function publishApprovedMedia(array $payload): never { throw new \RuntimeException('Instagram credentials are not configured.'); } }
