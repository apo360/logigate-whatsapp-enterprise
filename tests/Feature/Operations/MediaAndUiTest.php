<?php

namespace Tests\Feature\Operations;

use App\Application\Automation\Flows;
use App\Application\Crm\Consents;
use App\Application\Crm\Crm;
use App\Application\Inbox\Media;
use App\Application\Support\ServiceDesk;
use App\Livewire\Operations\Inbox;
use App\Models\InboundDelivery;
use App\Models\MessageAttachment;
use App\Models\ReplyOutbox;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class MediaAndUiTest extends OperationsTestCase
{
    private function attachment(): MessageAttachment
    {
        $this->receive(replace: ['type' => 'document', 'document' => ['id' => '787878', 'mime_type' => 'text/plain', 'filename' => '../../ficheiro.txt']]);

        return MessageAttachment::firstOrFail();
    }

    public function test_media_is_retrieved_only_on_authorized_request_and_stored_encrypted(): void
    {
        $a = $this->attachment();
        Http::assertNothingSent();
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['url' => 'https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=fake', 'file_size' => 16]), 'https://lookaside.fbsbx.com/*' => Http::response('FICHEIRO PRIVADO')]);
        app(Media::class)->load($this->actor, $a->public_id);
        $this->assertSame('available', $a->refresh()->state);
        $this->assertStringNotContainsString(base64_encode('FICHEIRO PRIVADO'), DB::table('message_attachments')->value('content'));
        $this->assertSame('FICHEIRO PRIVADO', base64_decode($a->content));
        Http::assertSentCount(2);
    }

    public function test_untrusted_download_url_and_mime_are_quarantined(): void
    {
        $a = $this->attachment();
        $this->fakeHttp(['*' => Http::response(['url' => 'https://evil.example.test/secret'])]);
        try {
            app(Media::class)->load($this->actor, $a->public_id);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }$this->assertSame('quarantined', $a->refresh()->state);
        Http::assertSentCount(1);
    }

    public function test_media_size_and_checksum_are_verified_before_download_is_available(): void
    {
        $a = $this->attachment();
        $a->update(['expected_hash' => str_repeat('0', 64)]);
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['url' => 'https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=fake']), 'https://lookaside.fbsbx.com/*' => Http::response('FICHEIRO PRIVADO')]);
        try {
            app(Media::class)->load($this->actor, $a->public_id);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }$this->assertNull($a->refresh()->content);
        $this->assertSame('quarantined', $a->state);
    }

    public function test_private_media_is_denied_before_provider_call(): void
    {
        $a = $this->attachment();
        $u = $this->member();
        $this->expectException(ModelNotFoundException::class);
        app(Media::class)->load($u, $a->public_id);
    }

    public function test_all_operations_pages_require_identity_and_render_with_authorized_session(): void
    {
        $this->get('/workspace/inbox')->assertRedirect('/login');
        $this->signIn($this->actor, $this->tenant);
        foreach (['/workspace/inbox', '/workspace/support', '/workspace/crm', '/workspace/campaigns', '/workspace/automations'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_livewire_history_escapes_inbound_html_and_saves_internal_note(): void
    {
        $c = $this->receive('<script>alert(1)</script>');
        $this->signIn($this->actor, $this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        Livewire::test(Inbox::class)->call('select', $c->public_id)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->set('note', 'Nota ficticia')->call('addNote')->assertSee('Nota ficticia');
        $this->assertSame(0, ReplyOutbox::count());
    }

    public function test_livewire_selection_cannot_bypass_channel_access(): void
    {
        $c = $this->receive();
        $u = $this->member();
        $this->signIn($u, $this->tenant);
        app(TenantContext::class)->set($this->tenant->id);
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(Inbox::class)->call('select', $c->public_id);
    }

    public function test_simple_crm_forms_persist_without_network_and_viewer_cannot_write(): void
    {
        $this->signIn($this->actor, $this->tenant);
        $this->postJson('/workspace/crm/contacts', ['name' => 'FORM CONTACT', 'phone' => '15550000077', 'tags' => []])->assertOk();
        $this->get('/workspace/crm')->assertOk()->assertSee('FORM CONTACT');
        $viewer = $this->member('viewer');
        $this->signIn($viewer, $this->tenant);
        $this->postJson('/workspace/crm/contacts', ['name' => 'Forbidden', 'phone' => '15550000078', 'tags' => []])->assertForbidden();
    }

    public function test_media_accepts_base64_sha_and_quarantines_invalid_digest(): void
    {
        $digest = hash('sha256', 'FICHEIRO PRIVADO');
        $this->receive(replace: ['type' => 'document', 'document' => ['id' => '787878', 'mime_type' => 'text/plain', 'sha256' => base64_encode(hex2bin($digest))]]);
        $this->assertSame($digest, MessageAttachment::firstOrFail()->expected_hash);
        $this->receive(id: 'wamid.InvalidHash', replace: ['type' => 'document', 'document' => ['id' => '787879', 'mime_type' => 'text/plain', 'sha256' => 'invalid']]);
        $this->assertSame(1, MessageAttachment::count());
        $this->assertTrue(InboundDelivery::where('reason', 'invalid_media_hash')->exists());
    }

    public function test_populated_workspace_pages_and_campaign_preview_render_without_private_code(): void
    {
        $conversation = $this->receive('Mensagem ficticia');
        $department = $this->department();
        app(ServiceDesk::class)->move($this->actor, $conversation->public_id, $conversation->version, 'queue', $department->id);
        $contact = $this->contact();
        $crm = app(Crm::class);
        $crm->lead($this->actor, $contact->public_id, 'Lead ficticio');
        $pipeline = $crm->pipeline($this->actor, 'Pipeline ficticio', [['name' => 'Inicio', 'probability' => 20], ['name' => 'Proposta', 'probability' => 80]]);
        $crm->opportunity($this->actor, ['contact' => $contact->public_id, 'pipeline' => $pipeline->public_id, 'title' => 'Proposta ficticia', 'amount_cents' => 10000, 'currency' => 'AOA']);
        $crm->activity($this->actor, ['contact' => $contact->public_id, 'assigned_user_id' => $this->actor->id, 'kind' => 'task', 'subject' => 'Tarefa ficticia', 'due_at' => now()]);
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-PREVIEW-UI');
        $campaign = $this->campaign($contact);
        $flows = app(Flows::class);
        $flow = $flows->create($this->actor, 'Fluxo ficticio', 'manual', ['conditions' => [], 'steps' => [['type' => 'tag', 'value' => 'novo']]]);
        $flows->state($this->actor, $flow->public_id, 'active');
        $flows->start($this->actor, $flow->public_id, $contact->public_id, null, 'populated-view');
        $this->signIn($this->actor, $this->tenant);
        foreach (['/workspace/inbox', '/workspace/support', '/workspace/crm', '/workspace/campaigns', '/workspace/automations'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get(route('ops.campaign-review', $campaign->public_id))->assertOk()->assertSee('Contacto comercial ficticio');
    }
}
