<?php

namespace Tests\Support;

use App\Application\Messaging\Templates;
use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\MessageTemplate;
use Illuminate\Support\Facades\Http;

abstract class ErpTestCase extends MessagingTestCase
{
    protected ErpIntegration $integration;

    protected ErpCredential $apiCredential;

    protected string $apiToken = 'fictional-erp-api-token-00000000000000000001';

    protected string $sharedSecret = 'fictional-exclusive-signing-secret-00000000001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['erp.enabled' => true]);
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['data' => [['id' => '333333', 'name' => 'portal_otp', 'language' => 'pt_PT', 'category' => 'AUTHENTICATION', 'status' => 'APPROVED', 'components' => [['type' => 'BODY', 'add_security_recommendation' => true], ['type' => 'BUTTONS', 'buttons' => [['type' => 'OTP', 'otp_type' => 'COPY_CODE', 'text' => 'Copiar codigo']]]]]]])]);
        app(Templates::class)->sync($this->sender);
        $auth = MessageTemplate::where('name', 'portal_otp')->firstOrFail();
        $this->integration = ErpIntegration::create(['name' => 'ERP ficticio', 'origin' => 'erp-company-fixture', 'actor_id' => $this->actor->id, 'channel_account_id' => $this->sender->id, 'authentication_template_id' => $auth->id, 'utility_template_id' => $this->template->id, 'base_url' => 'https://erp.example.test', 'epoch' => 1, 'accepting' => true, 'dispatch_paused' => false]);
        $this->integration->refresh();
        $this->apiCredential = ErpCredential::create(['erp_integration_id' => $this->integration->id, 'version' => 1, 'token_hash' => hash('sha256', $this->apiToken), 'shared_secret' => $this->sharedSecret, 'scopes' => ['notifications.submit', 'notifications.read']]);
        $this->fakeHttp(['https://erp.example.test/api/enterprise/v1/material' => function ($r) {
            $d = $r->data();

            return Http::response([...$d, 'recipient' => '15550000002', ...($d['purpose'] === 'authentication' ? ['code' => '80426791'] : ['parameters' => ['REF-FICTICIA']])]);
        }, 'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ErpFixture']]]), 'https://erp.example.test/api/enterprise/v1/status-events' => Http::response(['status' => 'processed'])]);
    }

    protected function erpInput(array $replace = []): array
    {
        return array_replace(['notification_id' => '9a8b2273-838e-43fc-8776-feb0334a1872', 'attempt' => 1, 'epoch' => 1, 'purpose' => 'authentication', 'material_reference' => '169f000a-05c5-4686-a8d8-422a52e0afef', 'expires_at' => now()->addMinutes(9)->startOfSecond()->utc()->toIso8601String()], $replace);
    }

    protected function erpPost(?array $body = null, string $key = 'erp-idempotency-0001')
    {
        return $this->withToken($this->apiToken)->withHeader('Idempotency-Key', $key)->postJson('/api/erp/v1/notifications', $body ?? $this->erpInput());
    }
}
