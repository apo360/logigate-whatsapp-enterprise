<?php

namespace App\Application\Crm;

use App\Application\Inbox\ChannelAccess;
use App\Models\Contact;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

final class ContactAccess
{
    /**
     * @return Builder<Contact> */
    public function query(User $actor): Builder
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'crm.view'), 403);
        $q = Contact::query();
        if (! app(TenantContext::class)->permits($actor, 'channels.manage')) {
            $channels = app(ChannelAccess::class)->ids($actor);
            $q->where(fn ($q) => $q->where('created_by', $actor->id)->orWhereIn('id', app(ChannelAccess::class)->query($actor)->select('contact_id')));
        }

        return $q;
    }

    public function get(User $actor, string $id): Contact
    {
        return $this->query($actor)->where('public_id', $id)->firstOrFail();
    }
}
