<?php

namespace Tests\Feature\Erp;

use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\ErpSubmission;
use App\Models\MessageOutbox;
use App\Models\OutboundMessage;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ErpTestCase;

class ApiTest extends ErpTestCase
{
    public function test_reference_only_submission_is_durable_and_idempotent(): void
    {
        $body = $this->erpInput();
        $a = $this->erpPost($body)->assertAccepted()->assertJsonPath('state', 'queued')->assertJsonPath('status_version', 1)->json('message_id');
        $b = $this->erpPost($body)->assertAccepted()->json('message_id');
        $this->assertSame($a, $b);
        $this->assertSame(1, ErpSubmission::withoutGlobalScopes()->count());
        $this->assertSame(1, MessageOutbox::withoutGlobalScopes()->count());
        Http::assertNothingSent();
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_same_key_different_material_reference_is_conflict(): void
    {
        $body = $this->erpInput();
        $this->erpPost($body)->assertAccepted();
        $this->erpPost(array_replace($body, ['material_reference' => (string) Str::uuid()]))->assertConflict();
    }

    public function test_same_business_attempt_cannot_be_resent_with_another_key(): void
    {
        $body = $this->erpInput();
        $this->erpPost($body)->assertAccepted();
        $this->erpPost($body, 'other-idempotency-0001')->assertConflict();
        $this->assertSame(1, OutboundMessage::withoutGlobalScopes()->count());
    }

    public function test_raw_code_and_tenant_injection_are_refused_before_persistence(): void
    {
        foreach (['code' => '80426791', 'otp' => '80426791', 'tenant_id' => 999, 'recipient' => '15550000002', 'parameters' => ['secret']] as $key => $value) {
            $this->erpPost($this->erpInput([$key => $value]))->assertUnprocessable();
        }
        $this->assertSame(0, ErpSubmission::withoutGlobalScopes()->count());
    }

    public function test_invalid_revoked_expired_and_scope_limited_credentials_fail_closed(): void
    {
        $this->apiToken = 'wrong-fictional-token-000000000000001';
        $this->erpPost()->assertUnauthorized();
        $this->apiToken = 'fictional-erp-api-token-00000000000000000001';
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->apiCredential->update(['scopes' => ['notifications.read']]));
        $this->erpPost()->assertForbidden();
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->apiCredential->update(['revoked_at' => now()]));
        $this->erpPost()->assertUnauthorized();
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->apiCredential->update(['revoked_at' => null, 'expires_at' => now()->subSecond()]));
        $this->erpPost()->assertUnauthorized();
    }

    public function test_status_query_is_scoped_to_integration_and_has_no_material(): void
    {
        $id = $this->erpPost()->json('message_id');
        $response = $this->withToken($this->apiToken)->getJson('/api/erp/v1/notifications/'.$id)->assertOk()->assertJsonMissingPath('code')->assertJsonMissingPath('recipient')->assertJsonMissingPath('parameters');
        $this->assertStringNotContainsString('80426791', $response->getContent());
        $this->withToken($this->apiToken)->getJson('/api/erp/v1/notifications/'.(string) Str::ulid())->assertNotFound();
    }

    public function test_closed_epoch_blocks_new_submissions_but_preserves_exact_replay(): void
    {
        $body = $this->erpInput();
        $id = $this->erpPost($body)->json('message_id');
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->integration->update(['accepting' => false, 'dispatch_paused' => true, 'epoch' => 2]));
        $this->erpPost($body)->assertAccepted()->assertJsonPath('message_id', $id);
        $this->erpPost($this->erpInput(['notification_id' => (string) Str::uuid(), 'epoch' => 2]), 'new-after-rollback')->assertConflict();
    }

    public function test_expired_new_request_is_rejected_but_existing_request_can_be_queried_after_expiry(): void
    {
        $body = $this->erpInput();
        $this->erpPost($body)->assertAccepted();
        $this->travel(10)->minutes();
        $this->erpPost($body)->assertAccepted();
        $this->erpPost($this->erpInput(['expires_at' => now()->subSecond()->toIso8601String(), 'notification_id' => (string) Str::uuid()]), 'expired-new-request')->assertUnprocessable();
    }

    public function test_disabled_integration_module_cannot_accept_even_valid_credentials(): void
    {
        config(['erp.enabled' => false]);
        $this->erpPost()->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_client_cannot_read_a_different_integrations_message_in_same_tenant(): void
    {
        $id = $this->erpPost()->json('message_id');
        app(TenantContext::class)->run($this->tenant->id, function (): void {
            $other = ErpIntegration::create(['name' => 'Other ERP', 'origin' => 'other-erp', 'actor_id' => $this->actor->id, 'channel_account_id' => $this->sender->id, 'base_url' => 'https://other.example.test', 'epoch' => 1, 'accepting' => true, 'dispatch_paused' => false]);
            ErpCredential::create(['erp_integration_id' => $other->id, 'version' => 1, 'token_hash' => hash('sha256', 'other-exclusive-erp-token-0000000000000001'), 'shared_secret' => $this->sharedSecret, 'scopes' => ['notifications.read']]);
        });
        $this->withToken('other-exclusive-erp-token-0000000000000001')->getJson('/api/erp/v1/notifications/'.$id)->assertNotFound();
    }

    public function test_errors_are_normalized_and_do_not_echo_raw_input(): void
    {
        $id = (string) Str::uuid();
        $r = $this->withHeader('X-Correlation-Id', $id)->erpPost($this->erpInput(['code' => '80426791']));
        $r->assertUnprocessable()->assertJsonPath('code', 'unknown_fields')->assertJsonPath('correlation_id', $id)->assertJsonPath('retryable', false)->assertHeader('X-Correlation-Id', $id);
        $this->assertStringNotContainsString('80426791', $r->getContent());
    }
}
