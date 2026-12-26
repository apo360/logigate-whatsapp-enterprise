<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Closure;

final class TenantContext
{
    private ?int $id = null;

    public function id(): ?int
    {
        return $this->id;
    }

    public function set(?int $id): void
    {
        $this->id = $id;
        setPermissionsTeamId($id);
        $user = auth()->user();
        if ($user instanceof User) {
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    public function permits(User $user, string $permission): bool
    {
        if (! $this->id || getPermissionsTeamId() !== $this->id
            || ! User::whereKey($user->id)->where('is_active', true)->exists()
            || ! Tenant::whereKey($this->id)->where('is_active', true)->exists()
            || ! Membership::where('tenant_id', $this->id)->where('user_id', $user->id)->where('is_active', true)->exists()) {
            return false;
        }
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return $user->hasPermissionTo($permission, 'web');
    }

    public function run(int $id, Closure $operation): mixed
    {
        $previous = $this->id;
        $this->set($id);
        try {
            return $operation();
        } finally {
            $this->set($previous);
        }
    }
}
