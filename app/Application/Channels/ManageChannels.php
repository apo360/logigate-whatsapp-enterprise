<?php

namespace App\Application\Channels;

use App\Models\AuditEvent;
use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\ChannelCredential;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ManageChannels
{
    /** @param array{name: string, external_id: string, environment: string} $data */
    public function account(User $actor, array $data): BusinessAccount
    {
        Gate::forUser($actor)->authorize('channels.manage');

        return DB::transaction(function () use ($actor, $data): BusinessAccount {
            $account = BusinessAccount::create($data);
            $this->audit($actor, 'account.created', 'business_account', $account->id);

            return $account;
        });
    }

    /** @param array{name: string, external_phone_id: string, phone_e164?: string|null} $data */
    public function channel(User $actor, BusinessAccount $account, array $data): ChannelAccount
    {
        Gate::forUser($actor)->authorize('channels.manage');
        Gate::forUser($actor)->authorize('view', $account);

        return DB::transaction(function () use ($actor, $account, $data): ChannelAccount {
            $channel = ChannelAccount::create([...$data, 'business_account_id' => $account->id, 'state' => 'configured']);
            $this->audit($actor, 'channel.created', 'channel', $channel->id);

            return $channel;
        });
    }

    public function rotate(User $actor, ChannelAccount $channel, #[\SensitiveParameter] string $token, ?string $expiresAt): void
    {
        Gate::forUser($actor)->authorize('credentials.manage');
        Gate::forUser($actor)->authorize('view', $channel);
        DB::transaction(function () use ($actor, $channel, $token, $expiresAt): void {
            ChannelAccount::whereKey($channel->id)->lockForUpdate()->firstOrFail();
            $version = (int) ChannelCredential::where('channel_account_id', $channel->id)->max('version') + 1;
            ChannelCredential::where('channel_account_id', $channel->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            ChannelCredential::create(['channel_account_id' => $channel->id, 'version' => $version, 'access_token' => $token, 'expires_at' => $expiresAt, 'created_by' => $actor->id]);
            $this->audit($actor, 'credential.rotated', 'channel', $channel->id, ['version' => $version]);
        });
    }

    public function disable(User $actor, ChannelAccount $channel): void
    {
        Gate::forUser($actor)->authorize('channels.manage');
        Gate::forUser($actor)->authorize('view', $channel);
        DB::transaction(function () use ($actor, $channel): void {
            $channel->update(['state' => 'disabled']);
            $this->audit($actor, 'channel.disabled', 'channel', $channel->id);
        });
    }

    /** @param array<string, int|string> $metadata */
    private function audit(User $actor, string $event, string $type, int $id, array $metadata = []): void
    {
        AuditEvent::create(['actor_id' => $actor->id, 'event' => $event, 'subject_type' => $type, 'subject_id' => $id, 'metadata' => array_intersect_key($metadata, ['version' => true]), 'created_at' => now()]);
    }
}
