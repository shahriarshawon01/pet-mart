<?php

namespace Tests\Support;

use App\Services\Sms\SmsSender;

/** Captures SMS instead of sending them. */
class FakeSms implements SmsSender
{
    public array $sent = [];

    public function send(string $phone, string $message): bool
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];

        return true;
    }

    public function lastCodeFor(string $phone): ?string
    {
        foreach (array_reverse($this->sent) as $sms) {
            if ($sms['phone'] === $phone && preg_match('/\b(\d{6})\b/', $sms['message'], $m)) {
                return $m[1];
            }
        }

        return null;
    }
}
