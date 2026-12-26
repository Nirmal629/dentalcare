<?php

namespace App\Services;

class SandboxMessageProvider
{
    public function simulate(string $key, string $channel, string $destination, string $subject, string $body): string
    {
        if (!in_array($channel, ['email', 'sms', 'whatsapp'], true) || blank($destination) || blank($body)) {
            return 'invalid';
        }

        return 'sandbox-'.$key;
    }
}
