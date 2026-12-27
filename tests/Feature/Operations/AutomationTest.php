<?php

namespace Tests\Feature\Operations;

use App\Application\Automation\Flows;
use App\Application\Automation\RunFlows;
use App\Application\Automation\Webhooks;
use App\Application\Crm\Consents;
use App\Application\Inbox\DispatchReply;
use App\Application\Inbox\InboundMessages;
use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\SubmitMessage;
use App\Models\AutomationFlow;
use App\Models\AutomationRun;
use App\Models\AutomationStep;
use App\Models\AutomationWebhook;
use App\Models\Contact;
use App\Models\ConversationReply;
use App\Models\CrmActivity;
use App\Models\Membership;
use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use App\Support\AutomationContext;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class AutomationTest extends OperationsTestCase
{
    private function flow(array $steps, string $trigger = 'manual', array $conditions = []): AutomationFlow
    {
        $f = app(Flows::class)->create($this->actor, 'Fluxo ficticio', $trigger, ['conditions' => $conditions, 'steps' => $steps]);
        app(Flows::class)->state($this->actor, $f->public_id, 'active');

        return $f;
    }

    public function test_linear_actions_are_atomic_and_idempotent(): void
    {
        $c = $this->contact();
        $f = $this->flow([['type' => 'tag', 'value' => 'novo'], ['type' => 'activity', 'text' => 'Tarefa ficticia']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'event-0001');
        $same = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'event-0001');
        $this->assertSame($r->id, $same->id);
        for ($i = 0; $i < 4; $i++) {
            app(RunFlows::class)->tick();
        }$this->assertSame('completed', $r->refresh()->state);
        $this->assertContains('novo', $c->refresh()->tags);
        $this->assertSame(1, CrmActivity::count());
        $this->assertSame(2, AutomationStep::count());
        Http::assertNothingSent();
    }

    public function test_wait_pause_and_resume_do_not_repeat_previous_steps(): void
    {
        $c = $this->contact();
        $f = $this->flow([['type' => 'tag', 'value' => 'primeiro'], ['type' => 'wait', 'seconds' => 60], ['type' => 'tag', 'value' => 'ultimo']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'event-0002');
        app(RunFlows::class)->tick();
        app(RunFlows::class)->tick();
        $this->assertSame('waiting', $r->refresh()->state);
        app(Flows::class)->state($this->actor, $f->public_id, 'paused');
        $this->travel(2)->minutes();
        $this->assertSame(0, app(RunFlows::class)->tick());
        app(Flows::class)->state($this->actor, $f->public_id, 'active');
        app(RunFlows::class)->tick();
        $this->assertSame('completed', $r->refresh()->state);
        $this->assertSame(['interessado', 'primeiro', 'ultimo'], $c->refresh()->tags);
    }

    public function test_conditions_prevent_actions_without_executing_input(): void
    {
        $c = $this->contact();
        $f = $this->flow([['type' => 'tag', 'value' => 'nao_aplicar']], conditions: ['tag' => 'ausente']);
        $r = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'event-0003');
        app(RunFlows::class)->tick();
        $this->assertSame('completed', $r->refresh()->state);
        $this->assertNotContains('nao_aplicar', $c->refresh()->tags);
    }

    public function test_arbitrary_code_graph_cycles_and_unknown_actions_are_refused(): void
    {
        $this->expectException(HttpException::class);
        app(Flows::class)->create($this->actor, 'Unsafe', 'manual', ['conditions' => [], 'steps' => [['type' => 'eval', 'code' => 'phpinfo();']]]);
    }

    public function test_inbound_trigger_runs_once_per_message_without_exposing_text(): void
    {
        $f = $this->flow([['type' => 'tag', 'value' => 'recebido']], 'inbound');
        $c = $this->receive('CORPO PRIVADO');
        $this->webhook($this->incoming('CORPO PRIVADO'))->assertOk();
        app(InboundMessages::class)->pending();
        $this->assertSame(1, AutomationRun::count());
        app(RunFlows::class)->tick();
        $this->assertContains('recebido', Contact::find($c->contact_id)->tags);
        $this->assertStringNotContainsString('CORPO PRIVADO', AutomationRun::get()->toJson());
    }

    public function test_automatic_reply_still_obeys_window_and_has_no_immediate_http(): void
    {
        $c = $this->receive();
        $f = $this->flow([['type' => 'reply', 'text' => 'Resposta ficticia']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, Contact::find($c->contact_id)->public_id, $c->public_id, 'event-reply');
        app(RunFlows::class)->tick();
        $this->assertSame(1, ConversationReply::count());
        Http::assertNothingSent();
        $this->assertSame('completed', $r->refresh()->state);
    }

    public function test_expired_window_fails_without_enqueuing_reply(): void
    {
        $c = $this->receive(timestamp: now()->subDays(2)->timestamp);
        $f = $this->flow([['type' => 'reply', 'text' => 'Resposta ficticia']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, Contact::find($c->contact_id)->public_id, $c->public_id, 'expired-reply');
        app(RunFlows::class)->tick();
        $this->assertSame('failed', $r->refresh()->state);
        $this->assertSame(0, ConversationReply::count());
        $this->assertSame(0, AutomationStep::count());
        Http::assertNothingSent();
    }

    public function test_signed_webhook_outbox_has_metadata_only_and_replays_same_event(): void
    {
        config(['operations.webhook_hosts' => ['automation.example.test']]);
        $connector = app(Webhooks::class)->connector($this->actor, 'CRM', 'https://automation.example.test', 'fictional-webhook-secret-0000000000001');
        $c = $this->contact();
        $f = $this->flow([['type' => 'webhook', 'connector' => $connector->public_id]]);
        app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'hook-event');
        app(RunFlows::class)->tick();
        $w = AutomationWebhook::first();
        $this->assertArrayNotHasKey('phone', $w->payload);
        $this->fakeHttp(['*' => Http::response([], 503)]);
        $this->assertSame(0, app(Webhooks::class)->publish());
        $this->travel(3)->seconds();
        $this->fakeHttp(['*' => Http::response([], 200)]);
        $this->assertSame(1, app(Webhooks::class)->publish());
        Http::assertSent(fn ($r) => $r->hasHeader('X-Logigate-Event', $w->event_id));
    }

    public function test_connectors_reject_unapproved_hosts_and_redirect_credentials(): void
    {
        config(['operations.webhook_hosts' => ['automation.example.test']]);
        $this->expectException(HttpException::class);
        app(Webhooks::class)->connector($this->actor, 'Unsafe', 'https://127.0.0.1', 'fictional-webhook-secret-0000000000001');
    }

    public function test_owner_revocation_stops_flow_before_any_effect(): void
    {
        $c = $this->contact();
        $f = $this->flow([['type' => 'tag', 'value' => 'blocked']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'revoked-owner');
        Membership::where('tenant_id', $this->tenant->id)->where('user_id', $this->actor->id)->update(['is_active' => false]);
        app(RunFlows::class)->tick();
        $this->assertSame('failed', $r->refresh()->state);
        $this->assertNotContains('blocked', $c->refresh()->tags);
    }

    public function test_run_cannot_be_replayed_in_another_tenant(): void
    {
        $c = $this->contact();
        $f = $this->flow([['type' => 'tag', 'value' => 'private']]);
        $r = app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'private-run');
        [$other] = $this->organization('Other');
        app(TenantContext::class)->set($other->id);
        $this->assertFalse(app(RunFlows::class)->step($r->id));
        app(TenantContext::class)->set($this->tenant->id);
        $this->assertSame('pending', $r->refresh()->state);
    }

    public function test_pausing_flow_blocks_already_queued_automatic_reply(): void
    {
        $c = $this->receive();
        $f = $this->flow([['type' => 'reply', 'text' => 'Resposta ficticia']]);
        app(Flows::class)->start($this->actor, $f->public_id, Contact::findOrFail($c->contact_id)->public_id, $c->public_id, 'pause-queued');
        app(RunFlows::class)->tick();
        app(Flows::class)->state($this->actor, $f->public_id, 'paused');
        $reply = ConversationReply::firstOrFail();
        app(DispatchReply::class)->handle($this->tenant->id, $reply->id);
        $this->assertSame('rejected', $reply->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_same_event_cannot_be_rebound_to_another_contact(): void
    {
        $c = $this->contact();
        $other = $this->contact('15550000066');
        $f = $this->flow([['type' => 'tag', 'value' => 'novo']]);
        app(Flows::class)->start($this->actor, $f->public_id, $c->public_id, null, 'same-event');
        $this->expectException(HttpException::class);
        app(Flows::class)->start($this->actor, $f->public_id, $other->public_id, null, 'same-event');
    }

    public function test_trigger_depth_caps_recursive_automation_and_restores_context(): void
    {
        $c = $this->contact();
        $this->flow([['type' => 'tag', 'value' => 'novo']], 'inbound');
        app(AutomationContext::class)->run(3, fn () => app(Flows::class)->trigger('inbound', $c, null, 'nested-event'));
        $this->assertSame(0, AutomationRun::count());
        $this->assertSame(0, app(AutomationContext::class)->depth());
    }

    public function test_utility_flow_rechecks_consent_before_dispatch_and_owns_retries(): void
    {
        $c = $this->receive(timestamp: now()->subDays(2)->timestamp);
        $contact = Contact::findOrFail($c->contact_id);
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'utility', 'granted', 'CASE-UTILITY-GRANT');
        $f = $this->flow([['type' => 'template', 'template' => $this->template->public_id, 'parameters' => ['Ficticio']]]);
        $run = app(Flows::class)->start($this->actor, $f->public_id, $contact->public_id, $c->public_id, 'utility-event');
        app(RunFlows::class)->tick();
        $this->assertSame('completed', $run->refresh()->state);
        $message = OutboundMessage::firstOrFail();
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'utility', 'revoked', 'CASE-UTILITY-REVOKE');
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::firstOrFail()->id);
        $this->assertSame('rejected', $message->refresh()->state);
        Http::assertNothingSent();
        $this->expectException(HttpException::class);
        app(SubmitMessage::class)->retry($this->actor, $message);
    }

    public function test_paused_flow_cancels_webhook_before_transport(): void
    {
        config(['operations.webhook_hosts' => ['automation.example.test']]);
        $connector = app(Webhooks::class)->connector($this->actor, 'CRM', 'https://automation.example.test', 'fictional-webhook-secret-0000000000001');
        $contact = $this->contact();
        $flow = $this->flow([['type' => 'webhook', 'connector' => $connector->public_id]]);
        app(Flows::class)->start($this->actor, $flow->public_id, $contact->public_id, null, 'pause-webhook');
        app(RunFlows::class)->tick();
        app(Flows::class)->state($this->actor, $flow->public_id, 'paused');
        $this->assertSame(0, app(Webhooks::class)->publish());
        $this->assertSame('cancelled', AutomationWebhook::firstOrFail()->state);
        Http::assertNothingSent();
    }
}
