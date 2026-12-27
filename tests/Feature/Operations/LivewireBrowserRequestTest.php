<?php

namespace Tests\Feature\Operations;

use App\Models\Membership;
use App\Support\TenantContext;
use Tests\Support\OperationsTestCase;

class LivewireBrowserRequestTest extends OperationsTestCase
{
    private function snapshot(string $path = '/workspace/inbox'): string
    {
        $html = $this->get($path)->assertOk()->getContent();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $html, $matches));

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function update(string $snapshot, string $method, array $params = [])
    {
        return $this->postJson('/livewire/update', ['_token' => session()->token(), 'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => $method === '' ? [] : [['path' => '', 'method' => $method, 'params' => $params]]]]], ['X-Livewire' => 'true']);
    }

    public function test_real_browser_update_keeps_tenant_during_action_and_cleans_it_afterwards(): void
    {
        $conversation = $this->receive('Historico de teste');
        $this->signIn($this->actor, $this->tenant);
        $snapshot = $this->snapshot();
        $this->update($snapshot, 'select', [$conversation->public_id])->assertOk()->assertSee('Historico de teste');
        $this->assertNull(app(TenantContext::class)->id());
        $this->assertNull(getPermissionsTeamId());
    }

    public function test_membership_revocation_is_checked_on_real_update(): void
    {
        $c = $this->receive();
        $this->signIn($this->actor, $this->tenant);
        $snapshot = $this->snapshot();
        Membership::where('tenant_id', $this->tenant->id)->where('user_id', $this->actor->id)->update(['is_active' => false]);
        $this->update($snapshot, 'select', [$c->public_id])->assertForbidden();
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_mfa_revocation_is_checked_on_real_update(): void
    {
        $this->receive();
        $this->signIn($this->actor, $this->tenant);
        $snapshot = $this->snapshot();
        $this->actor->update(['two_factor_version' => 2]);
        $this->update($snapshot, 'older')->assertForbidden()->assertJson(['error' => 'mfa_required']);
    }

    public function test_snapshot_does_not_authorize_access_after_switching_to_other_company(): void
    {
        $c = $this->receive();
        $this->signIn($this->actor, $this->tenant);
        $snapshot = $this->snapshot();
        [$other,$user] = $this->organization('Beta');
        $this->signIn($user, $other);
        $this->update($snapshot, 'select', [$c->public_id])->assertNotFound();
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_template_preview_real_update_has_the_same_context_guards(): void
    {
        $this->signIn($this->actor, $this->tenant);
        $snapshot = $this->snapshot('/workspace/templates');
        $this->update($snapshot, 'select', [$this->template->public_id])->assertOk()->assertSee('shipment_update');
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_public_status_update_remains_available_without_a_workspace_session(): void
    {
        $snapshot = $this->snapshot('/');
        $this->update($snapshot, '')->assertOk();
        $this->assertNull(app(TenantContext::class)->id());
    }
}
