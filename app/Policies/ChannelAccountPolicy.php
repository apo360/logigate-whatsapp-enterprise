<?php

namespace App\Policies;

use App\Models\ChannelAccount;
use App\Models\User;
use App\Support\TenantContext;

class ChannelAccountPolicy
{
    public function view(User $user, ChannelAccount $channel): bool
    {
        $context = app(TenantContext::class);

        return $channel->tenant_id === $context->id() && $context->permits($user, 'channels.view');
    }
}
