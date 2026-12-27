<?php

namespace Tests\Support;

use App\Application\Messaging\Connections;
use App\Application\Messaging\SubmitMessage;
use App\Application\Messaging\Templates;
use App\Models\ChannelAccount;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\ProviderApplication;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;

abstract class MessagingTestCase extends OrganizationTestCase
{
    protected Tenant $tenant;

    protected User $actor;

    protected ChannelAccount $sender;

    protected ChannelConnection $connection;

    protected MessageTemplate $template;

    protected ProviderApplication $providerApp;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->tenant,$this->actor] = $this->organization();
        [, $this->sender] = $this->channel($this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        ChannelCredential::create(['channel_account_id' => $this->sender->id, 'version' => 1, 'created_by' => $this->actor->id, 'access_token' => 'fictional-meta-token']);
        $this->providerApp = ProviderApplication::create(['name' => 'Fictional application', 'external_id' => '101010', 'app_secret' => 'fictional-app-secret', 'verify_token' => 'fictional-verify-token']);
        $this->connection = app(Connections::class)->bind($this->sender, $this->providerApp);
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['data' => [$this->definition()]])]);
        app(Templates::class)->sync($this->sender);
        $this->template = MessageTemplate::firstOrFail();
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.Fictional001']]])]);
    }

    protected function definition(string $status = 'APPROVED', string $category = 'UTILITY'): array
    {
        return ['id' => '222222', 'name' => 'shipment_update', 'language' => 'pt_PT', 'category' => $category, 'status' => $status, 'components' => [['type' => 'BODY', 'text' => 'Referência {{1}} disponível.']]];
    }

    protected function input(array $replace = []): array
    {
        return array_replace(['idempotency_key' => 'fictional-key-0001', 'channel' => $this->sender->public_id, 'template' => $this->template->public_id, 'recipient' => '15550000002', 'parameters' => ['REF-FICTICIA']], $replace);
    }

    protected function submit(array $replace = []): OutboundMessage
    {
        return app(SubmitMessage::class)->submit($this->actor, $this->input($replace));
    }

    protected function receipt(string $status = 'delivered', string $wamid = 'wamid.Fictional001', ?int $timestamp = null, array $replace = []): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [['id' => $this->connection->waba_id, 'changes' => [['field' => 'messages', 'value' => ['metadata' => ['phone_number_id' => $this->connection->phone_id], 'statuses' => [array_replace(['id' => $wamid, 'status' => $status, 'timestamp' => (string) ($timestamp ?? time())], $replace)]]]]]]];
    }

    protected function webhook(array $body, ?string $signature = null, ?ProviderApplication $application = null)
    {
        $application ??= $this->providerApp;
        $raw = json_encode($body, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/webhooks/meta/'.$application->public_id, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature ?? 'sha256='.hash_hmac('sha256', $raw, $application->app_secret)], $raw);
    }
}
