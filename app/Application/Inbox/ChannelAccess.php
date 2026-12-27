<?php

namespace App\Application\Inbox;

use App\Models\ChannelAccount;
use App\Models\ChannelGrant;
use App\Models\Conversation;
use App\Models\DepartmentMember;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

final class ChannelAccess
{
    /**
     * @return list<int> */
    public function ids(User $user): array
    {
        $ctx = app(TenantContext::class);
        if (! $ctx->permits($user, 'messages.view')) {
            return [];
        }
        if ($ctx->permits($user, 'channels.manage')) {
            return ChannelAccount::pluck('id')->all();
        }

        return ChannelGrant::where('user_id', $user->id)->pluck('channel_account_id')->all();
    }

    public function allows(User $user, int $channel): bool
    {
        return in_array($channel, $this->ids($user), true);
    }

    /** @return Builder<Conversation> */
    public function query(User $user): Builder
    {
        $q = Conversation::whereIn('channel_account_id', $this->ids($user));
        if (! app(TenantContext::class)->permits($user, 'channels.manage')) {
            $q->where(fn ($q) => $q->whereNull('department_id')->orWhereIn('department_id', DepartmentMember::where('user_id', $user->id)->where('is_active', true)->select('department_id')));
        }

        return $q;
    }

    public function conversation(User $user, string $id): Conversation
    {
        $c = $this->query($user)->where('public_id', $id)->firstOrFail();
        if ($c->getAttribute('department_id') !== null && ! app(TenantContext::class)->permits($user, 'channels.manage')) {
            abort_unless(DepartmentMember::where('department_id', $c->getAttribute('department_id'))->where('user_id', $user->id)->where('is_active', true)->exists(), 404);
        }

        return $c;
    }

    public function assert(User $user, int $channel): void
    {
        abort_unless($this->allows($user, $channel), 404);
    }
}
