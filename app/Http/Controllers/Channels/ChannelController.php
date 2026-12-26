<?php

namespace App\Http\Controllers\Channels;

use App\Application\Channels\ManageChannels;
use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\ChannelCredential;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class ChannelController
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('channels.view');
        $accounts = BusinessAccount::orderBy('name')->get();
        $channels = ChannelAccount::orderBy('name')->get()->map(function (ChannelAccount $channel) use ($accounts): array {
            $credential = ChannelCredential::where('channel_account_id', $channel->id)->whereNull('revoked_at')->first(['channel_account_id', 'expires_at']);

            return ['id' => $channel->public_id, 'name' => $channel->name, 'phone_number_id' => $channel->external_phone_id,
                'phone' => $channel->phone_e164, 'state' => $channel->state, 'environment' => $accounts->firstWhere('id', $channel->business_account_id)?->environment,
                'credential_status' => ! $credential ? 'missing' : ($credential->expires_at?->isPast() ? 'expired' : 'stored'), 'provider_verified' => false];
        });
        if ($request->expectsJson()) {
            return response()->json(['data' => $channels]);
        }

        return view('workspace.channels', ['accounts' => $accounts, 'channels' => $channels, 'tenant' => Tenant::findOrFail(app(TenantContext::class)->id())]);
    }

    public function account(Request $request, ManageChannels $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('channels.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'external_id' => ['required', 'string', 'regex:/^[0-9]{1,64}$/D', Rule::unique('business_accounts', 'external_id')], 'environment' => ['required', Rule::in(['test', 'production'])]]);
        $account = $service->account($request->user(), $data);

        return $request->expectsJson() ? response()->json(['id' => $account->public_id, 'state' => 'configured', 'provider_verified' => false], 201) : redirect()->route('channels.index')->with('status', 'Conta registada localmente. A ligação à Meta ainda não foi verificada.');
    }

    public function channel(Request $request, ManageChannels $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('channels.manage');
        $data = $request->validate(['account_id' => ['required', 'string'], 'name' => ['required', 'string', 'max:255'], 'external_phone_id' => ['required', 'string', 'regex:/^[0-9]{1,64}$/D', Rule::unique('channel_accounts', 'external_phone_id')], 'phone_e164' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{9,14}$/D']]);
        $account = BusinessAccount::where('public_id', $data['account_id'])->firstOrFail();
        unset($data['account_id']);
        $channel = $service->channel($request->user(), $account, $data);

        return $request->expectsJson() ? response()->json(['id' => $channel->public_id, 'state' => 'configured', 'provider_verified' => false], 201) : redirect()->route('channels.index')->with('status', 'Número registado localmente, sem efectuar chamadas à Meta.');
    }

    public function credentials(Request $request, string $channel, ManageChannels $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('credentials.manage');
        $record = ChannelAccount::where('public_id', $channel)->firstOrFail();
        $data = $request->validate(['access_token' => ['required', 'string', 'min:8', 'max:8192'], 'expires_at' => ['nullable', 'date', 'after:now']]);
        $service->rotate($request->user(), $record, $data['access_token'], $data['expires_at'] ?? null);

        return $request->expectsJson() ? response()->json(['status' => 'stored', 'provider_verified' => false]) : redirect()->route('channels.index')->with('status', 'Credencial guardada cifrada. O valor não volta a ser apresentado.');
    }

    public function disable(Request $request, string $channel, ManageChannels $service): JsonResponse|RedirectResponse
    {
        $record = ChannelAccount::where('public_id', $channel)->firstOrFail();
        $service->disable($request->user(), $record);

        return $request->expectsJson() ? response()->json(['state' => 'disabled']) : redirect()->route('channels.index')->with('status', 'Canal desactivado localmente; histórico preservado.');
    }
}
