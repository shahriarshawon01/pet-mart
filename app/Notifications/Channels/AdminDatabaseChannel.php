<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/** Database channel that also fills the indexed columns used to filter (site) and resolve (subject_key, product_id) alerts. */
class AdminDatabaseChannel extends DatabaseChannel
{
    protected function buildPayload($notifiable, Notification $notification)
    {
        $payload = parent::buildPayload($notifiable, $notification);
        $data = $payload['data'] ?? [];
        $payload['product_id'] = $data['product_id'] ?? null;
        $payload['site'] = $data['site'] ?? ($payload['product_id'] ? 'pet' : null);
        $payload['subject_key'] = $data['subject'] ?? ($payload['product_id'] ? 'product:'.$payload['product_id'] : null);

        return $payload;
    }
}
