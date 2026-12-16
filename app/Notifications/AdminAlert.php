<?php

namespace App\Notifications;

use App\Notifications\Channels\AdminDatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * A generic "something needs staff attention" alert for the admin bell, used by every site except
 * pet listings (which keep ListingSubmitted). The admin UI renders it from these fields only.
 */
class AdminAlert extends Notification
{
    /**
     * @param  string  $site  site key, e.g. "matrimony"
     * @param  string  $kind  e.g. "mat_verification_submitted" (the bell picks an icon for it)
     * @param  string  $subject  "<type>:<id>", used to resolve the alert once handled
     * @param  string  $link  admin route to open, e.g. "/admin/matrimony/verifications"
     */
    public function __construct(
        private string $site,
        private string $kind,
        private string $subject,
        private string $title,
        private string $message,
        private string $link,
        private array $meta = [],
        private ?string $image = null,
    ) {}

    /** Website this alert belongs to (site key). */
    public function site(): string
    {
        return $this->site;
    }

    public function via(object $notifiable): array
    {
        return [AdminDatabaseChannel::class];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->kind;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'site' => $this->site,
            'subject' => $this->subject,
            'title' => $this->title,
            'message' => $this->message,
            'link' => $this->link,
            'meta' => array_values(array_filter($this->meta)),
            'image' => $this->image,
        ];
    }
}
