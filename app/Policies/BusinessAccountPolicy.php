<?php

namespace App\Policies;

use App\Models\BusinessAccount;
use App\Models\User;
use App\Support\TenantContext;

class BusinessAccountPolicy
{
    public function view(User $user, BusinessAccount $account): bool
    {
        $context = app(TenantContext::class);

        return $account->tenant_id === $context->id() && $context->permits($user, 'channels.view');
    }
}
