<?php

namespace Tests\Feature\Operations;

use App\Application\Inbox\ChannelAccess;
use App\Application\Support\ServiceDesk;
use App\Models\AssignmentEvent;
use App\Models\ChannelGrant;
use App\Models\ConversationMessage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class SupportTest extends OperationsTestCase
{
    public function test_assignment_transfer_is_versioned_and_keeps_audit(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $u = $this->member();
        $s = app(ServiceDesk::class);
        $m = $s->operator($this->actor, $d, $u, [$this->sender->id]);
        $s->availability($u, $m->id, true);
        $s->move($this->actor, $c->public_id, $c->version, 'assign', $d->id, $u->id);
        $this->assertSame($u->id, $c->refresh()->assigned_user_id);
        $this->assertNotNull($c->response_due_at);
        $this->assertSame(1, AssignmentEvent::count());
        $this->expectException(HttpException::class);
        $s->move($this->actor, $c->public_id, 1, 'close');
    }

    public function test_department_privacy_is_additional_to_channel_grant(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $u = $this->member();
        ChannelGrant::create(['channel_account_id' => $this->sender->id, 'user_id' => $u->id]);
        app(ServiceDesk::class)->move($this->actor, $c->public_id, $c->version, 'queue', $d->id);
        $this->assertSame(0, app(ChannelAccess::class)->query($u)->count());
        $this->expectException(ModelNotFoundException::class);
        app(ChannelAccess::class)->conversation($u, $c->public_id);
    }

    public function test_unavailable_and_over_capacity_operators_cannot_receive_assignments(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $u = $this->member();
        $s = app(ServiceDesk::class);
        $s->operator($this->actor, $d, $u, [$this->sender->id], 1);
        $this->expectException(HttpException::class);
        $s->move($this->actor, $c->public_id, $c->version, 'assign', $d->id, $u->id);
    }

    public function test_distribution_respects_working_hours_capacity_and_channel(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $u = $this->member();
        $s = app(ServiceDesk::class);
        $m = $s->operator($this->actor, $d, $u, [$this->sender->id], 1);
        $s->availability($u, $m->id, true);
        $s->move($this->actor, $c->public_id, $c->version, 'queue', $d->id);
        $this->travelTo(now()->setTime(12, 0));
        $this->assertSame(1, $s->distribute($this->actor, $d));
        $this->assertSame(0, $s->distribute($this->actor, $d));
        $this->assertSame($u->id, $c->refresh()->assigned_user_id);
    }

    public function test_closed_schedule_does_not_assign(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $s = app(ServiceDesk::class);
        $s->move($this->actor, $c->public_id, $c->version, 'queue', $d->id);
        $d->update(['schedule' => ['days' => [1], 'start' => '08:00', 'end' => '09:00']]);
        $this->travelTo(now()->startOfWeek()->setTime(15, 0));
        $this->assertSame(0, $s->distribute($this->actor, $d));
    }

    public function test_priority_changes_and_sla_escalation_are_idempotent(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $s = app(ServiceDesk::class);
        $s->move($this->actor, $c->public_id, $c->version, 'queue', $d->id);
        $this->travel(2)->minutes();
        $this->assertSame(1, $s->escalate($this->actor));
        $this->assertSame(0, $s->escalate($this->actor));
        $this->assertSame(3, $c->refresh()->priority);
        $this->assertNotNull($c->escalated_at);
    }

    public function test_another_operator_cannot_steal_assigned_conversation(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $s = app(ServiceDesk::class);
        $a = $this->member();
        $b = $this->member();
        foreach ([$a, $b] as $u) {
            $m = $s->operator($this->actor, $d, $u, [$this->sender->id]);
            $s->availability($u, $m->id, true);
        }$s->move($this->actor, $c->public_id, $c->version, 'assign', $d->id, $a->id);
        $this->expectException(HttpException::class);
        $s->move($b, $c->public_id, $c->refresh()->version, 'assign', $d->id, $b->id);
    }

    public function test_operator_can_transfer_own_conversation_to_available_peer(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $s = app(ServiceDesk::class);
        $a = $this->member();
        $b = $this->member();
        foreach ([$a, $b] as $u) {
            $m = $s->operator($this->actor, $d, $u, [$this->sender->id]);
            $s->availability($u, $m->id, true);
        }$s->move($this->actor, $c->public_id, $c->version, 'assign', $d->id, $a->id);
        $s->move($a, $c->public_id, $c->refresh()->version, 'transfer', $d->id, $b->id);
        $this->assertSame($b->id, $c->refresh()->assigned_user_id);
        $this->assertSame(2, AssignmentEvent::count());
    }

    public function test_reopening_on_new_inbound_retains_history_and_resets_waiting_cycle(): void
    {
        $c = $this->receive();
        $s = app(ServiceDesk::class);
        $s->move($this->actor, $c->public_id, $c->version, 'close');
        $this->travel(2)->minutes();
        $this->receive('Outra mensagem', 'wamid.NewCycle');
        $this->assertSame('open', $c->refresh()->state);
        $this->assertNull($c->closed_at);
        $this->assertSame(2, ConversationMessage::count());
    }

    public function test_non_manager_cannot_register_operators(): void
    {
        $u = $this->member();
        $d = $this->department();
        $this->expectException(HttpException::class);
        app(ServiceDesk::class)->operator($u, $d, $u, [$this->sender->id]);
    }

    public function test_capacity_blocks_second_assignment_and_sla_routes_to_escalation_queue(): void
    {
        $first = $this->receive();
        $second = $this->receive(id: 'wamid.OtherContact', replace: ['from' => '15550000022']);
        $department = $this->department();
        $target = $this->department();
        $department->update(['escalation_department_id' => $target->id]);
        $operator = $this->member();
        $desk = app(ServiceDesk::class);
        $member = $desk->operator($this->actor, $department, $operator, [$this->sender->id], 1);
        $desk->availability($operator, $member->id, true);
        $desk->move($this->actor, $first->public_id, $first->version, 'assign', $department->id, $operator->id);
        try {
            $desk->move($this->actor, $second->public_id, $second->version, 'assign', $department->id, $operator->id);
            $this->fail('Capacity must be enforced');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->travel(2)->minutes();
        $desk->escalate($this->actor);
        $this->assertSame($target->id, $first->refresh()->department_id);
        $this->assertNull($first->assigned_user_id);
    }
}
