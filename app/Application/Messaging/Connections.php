<?php

namespace App\Application\Messaging;

use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\ProviderApplication;
use Illuminate\Support\Facades\DB;

final class Connections
{
    public function bind(ChannelAccount $channel, ProviderApplication $application): ChannelConnection
    {
        return DB::transaction(function () use ($channel, $application): ChannelConnection {
            $channel = ChannelAccount::whereKey($channel->id)->lockForUpdate()->firstOrFail();
            abort_if($channel->state === 'disabled', 422, 'channel_disabled');
            $account = BusinessAccount::findOrFail($channel->business_account_id);
            $credential = ChannelCredential::where('channel_account_id', $channel->id)->whereNull('revoked_at')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByDesc('version')->first();
            abort_unless($credential !== null, 422, 'credential_missing');
            // Uma aplicação por canal: mudar de aplicação exige decisão operacional futura.
            $previous = ChannelConnection::where('channel_account_id', $channel->id)->first();
            abort_if($previous && $previous->provider_application_id !== $application->id, 409, 'application_binding_immutable');

            return ChannelConnection::firstOrCreate(['channel_account_id' => $channel->id, 'channel_credential_id' => $credential->id, 'provider_application_id' => $application->id, 'graph_version' => config('messaging.graph_version')], [
                'waba_id' => $account->external_id, 'phone_id' => $channel->external_phone_id, 'graph_version' => config('messaging.graph_version'),
            ]);
        });
    }

    public function current(ChannelAccount $channel): ChannelConnection
    {
        $last = ChannelConnection::where('channel_account_id', $channel->id)->latest('id')->first();
        abort_unless($last !== null, 422, 'application_not_bound');

        return $this->bind($channel, ProviderApplication::findOrFail($last->provider_application_id));
    }
}
