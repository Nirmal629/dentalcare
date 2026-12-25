<?php
namespace App\Services\Providers;
use App\Contracts\OutboundProvider;
class YouTubeProvider implements OutboundProvider { public function isConfigured(): bool { return false; } public function publishApprovedVideo(array $payload): never { throw new \RuntimeException('YouTube credentials are not configured.'); } }
