<?php

namespace Tests\Feature\Messaging;

use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use Tests\Support\MessagingTestCase;

class WorkspaceTest extends MessagingTestCase
{
    public function test_workspace_requires_identity_and_mfa(): void
    {
        $this->get('/workspace/communication')->assertRedirect('/login');
        $this->signIn($this->actor, $this->tenant, false);
        $this->get('/workspace/communication')->assertRedirect(route('mfa.show'));
    }

    public function test_authorized_submission_view_has_metadata_only(): void
    {
        $this->signIn($this->actor, $this->tenant);
        $this->postJson('/workspace/messages', $this->input())->assertAccepted()->assertJsonPath('state', 'queued');
        $this->get('/workspace/communication')->assertOk()->assertSee('shipment_update')->assertSee('queued')->assertDontSee('REF-FICTICIA')->assertDontSee('15550000002');
        $this->assertSame(1, OutboundMessage::withoutGlobalScopes()->count());
    }

    public function test_viewer_cannot_submit(): void
    {
        [$tenant,$user] = $this->organization('Viewer', role: 'viewer');
        $this->signIn($user, $tenant);
        $this->postJson('/workspace/messages', $this->input())->assertForbidden();
        $this->assertSame(0, OutboundMessage::withoutGlobalScopes()->count());
    }

    public function test_other_tenant_channel_or_template_is_inaccessible(): void
    {
        [$tenant,$user] = $this->organization('Other');
        $this->signIn($user, $tenant);
        $this->postJson('/workspace/messages', $this->input())->assertNotFound();
        $this->postJson('/workspace/channels/'.$this->sender->public_id.'/templates/sync')->assertNotFound();
        $this->assertSame(0, MessageAttempt::withoutGlobalScopes()->count());
    }

    public function test_validation_does_not_flash_sensitive_input(): void
    {
        $this->signIn($this->actor, $this->tenant);
        $this->post('/workspace/messages', $this->input(['recipient' => 'PRIVATE-INVALID']))->assertRedirect();
        $this->assertNull(session()->getOldInput('recipient'));
        $this->assertNull(session()->getOldInput('parameters'));
        $this->assertNull(session()->getOldInput('idempotency_key'));
    }

    public function test_disabled_mode_rejects_webhook_and_message_without_http(): void
    {
        $this->signIn($this->actor, $this->tenant);
        config(['messaging.mode' => 'disabled']);
        $this->postJson('/workspace/messages', $this->input())->assertStatus(503);
        $this->webhook($this->receipt())->assertStatus(503);
        $this->assertSame(0, OutboundMessage::withoutGlobalScopes()->count());
    }
}
