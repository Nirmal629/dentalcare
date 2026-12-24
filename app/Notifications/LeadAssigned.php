<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeadAssigned extends Notification
{
    use Queueable;

    public function __construct(private readonly Lead $lead) {}

    public function via(object $notifiable): array { return ['database']; }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'lead_assigned',
            'organization_id' => $this->lead->organization_id,
            'title' => 'Lead assigned to you',
            'lead_reference' => $this->lead->reference,
            'lead_id' => $this->lead->id,
            'name' => $this->lead->full_name,
            'phone' => $this->lead->phone,
            'source' => $this->lead->source_url ?: 'Website contact page',
            'url' => route('organization.leads.show', [$this->lead->organization->slug, $this->lead->id]),
        ];
    }
}
