<?php

namespace App\Application\Support;

use App\Application\Automation\Flows;
use App\Application\Inbox\ChannelAccess;
use App\Models\AssignmentEvent;
use App\Models\ChannelAccount;
use App\Models\ChannelGrant;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\DepartmentMember;
use App\Models\Membership;
use App\Models\User;
use App\Models\WorkspaceChange;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class ServiceDesk
{
    /** @param array<string,mixed> $input */
    public function department(User $actor, array $input): Department
    {
        $this->manage($actor);
        $d = Validator::make($input, ['name' => 'required|string|max:100', 'timezone' => 'required|timezone', 'first_response_seconds' => 'required|integer|min:60|max:86400', 'resolution_seconds' => 'required|integer|min:60|max:604800', 'schedule' => 'required|array', 'schedule.days' => 'required|array|min:1|max:7', 'schedule.days.*' => 'integer|min:1|max:7', 'schedule.start' => 'required|date_format:H:i', 'schedule.end' => 'required|date_format:H:i'])->validate();
        abort_unless($d['schedule']['start'] < $d['schedule']['end'], 422, 'invalid_working_hours');

        $d['schedule']['days'] = array_values(array_unique(array_map('intval', $d['schedule']['days'])));

        return Department::create($d);
    }

    /** @param list<int> $channels */
    public function operator(User $actor, Department $department, User $user, array $channels, int $capacity = 5): DepartmentMember
    {
        $this->manage($actor);
        abort_unless(Membership::where('tenant_id', $department->tenant_id)->where('user_id', $user->id)->where('is_active', true)->exists(), 422, 'operator_not_member');
        abort_unless($capacity >= 1 && $capacity <= 100, 422);

        return DB::transaction(function () use ($department, $user, $channels, $capacity): DepartmentMember {
            foreach ($channels as $id) {
                ChannelAccount::findOrFail($id);
                ChannelGrant::firstOrCreate(['channel_account_id' => $id, 'user_id' => $user->id]);
            }

            return DepartmentMember::updateOrCreate(['department_id' => $department->id, 'user_id' => $user->id], ['capacity' => $capacity, 'is_active' => true, 'available' => false]);
        });
    }

    public function availability(User $actor, int $member, bool $available): void
    {
        $m = DepartmentMember::findOrFail($member);
        abort_unless($m->user_id === $actor->id || app(TenantContext::class)->permits($actor, 'conversations.manage'), 403);
        $m->update(['available' => $available]);
    }

    public function move(User $actor, string $id, int $expected, string $action, ?int $department = null, ?int $user = null, int $priority = 0): Conversation
    {
        $c = app(ChannelAccess::class)->conversation($actor, $id);
        abort_unless(app(TenantContext::class)->permits($actor, 'conversations.assign'), 403);

        return DB::transaction(function () use ($actor, $c, $expected, $action, $department, $user, $priority): Conversation {
            $c = Conversation::whereKey($c->id)->lockForUpdate()->firstOrFail();
            abort_unless($c->version === $expected, 409, 'conversation_changed');
            $manager = app(TenantContext::class)->permits($actor, 'conversations.manage');
            abort_unless($manager || $c->assigned_user_id === null || $c->assigned_user_id === $actor->id, 403, 'conversation_owned_by_another_operator');
            if ($action === 'close' && $c->state === 'closed') {
                return $c;
            }
            $from = $c->assigned_user_id;
            if (in_array($action, ['assign', 'transfer', 'queue'], true)) {
                abort_unless($department !== null, 422);
                $d = Department::whereKey($department)->lockForUpdate()->firstOrFail();
                if ($user !== null) {
                    abort_unless($manager || $action === 'transfer' || $user === $actor->id, 403);
                    $this->assertOperator($d, $c, $user);
                }
                $c->fill(['department_id' => $d->id, 'assigned_user_id' => $user, 'state' => 'open', 'response_due_at' => ($c->waiting_since ?? $c->last_inbound_at ?? now())->copy()->addSeconds($d->first_response_seconds), 'resolution_due_at' => $c->resolution_due_at ?? now()->addSeconds($d->resolution_seconds), 'escalated_at' => null]);
            } elseif ($action === 'close') {
                $c->fill(['state' => 'closed', 'closed_at' => now(), 'assigned_user_id' => null]);
            } elseif ($action === 'wait') {
                $c->state = 'waiting';
            } elseif ($action === 'priority') {
                abort_unless($priority >= 0 && $priority <= 3, 422);
                $c->priority = $priority;
            } elseif ($action === 'reopen') {
                $c->fill(['state' => 'open', 'closed_at' => null]);
            } else {
                abort(422, 'invalid_transition');
            }
            $c->version++;
            $c->save();
            if ($action === 'close') {
                app(Flows::class)->trigger('conversation.closed', Contact::findOrFail($c->contact_id), $c, $c->public_id.':'.$c->version);
            }
            AssignmentEvent::create(['conversation_id' => $c->id, 'actor_id' => $actor->id, 'kind' => $action, 'from_user_id' => $from, 'to_user_id' => $c->assigned_user_id, 'department_id' => $c->department_id]);
            WorkspaceChange::create(['channel_account_id' => $c->channel_account_id, 'conversation_id' => $c->id, 'kind' => 'assignment.updated']);

            return $c;
        });
    }

    public function distribute(User $actor, Department $department): int
    {
        $this->manage($actor);
        if (! $this->isOpen($department)) {
            return 0;
        }$count = 0;

        return DB::transaction(function () use ($department, $actor, &$count): int {
            Department::whereKey($department->id)->lockForUpdate()->firstOrFail();
            $queue = Conversation::where('department_id', $department->id)->whereNull('assigned_user_id')->where('state', 'open')->orderByDesc('priority')->orderBy('created_at')->limit(100)->get();
            foreach ($queue as $c) {
                $best = null;
                $load = PHP_INT_MAX;
                foreach (DepartmentMember::where('department_id', $department->id)->where('available', true)->where('is_active', true)->orderBy('updated_at')->orderBy('id')->get() as $m) {
                    $u = User::find($m->user_id);
                    if (! $u || ! app(TenantContext::class)->permits($u, 'messages.submit') || ! app(ChannelAccess::class)->allows($u, $c->channel_account_id)) {
                        continue;
                    }$n = Conversation::where('assigned_user_id', $u->id)->whereIn('state', ['open', 'waiting'])->count();
                    if ($n < $m->capacity && $n < $load) {
                        $load = $n;
                        $best = $m;
                    }
                }
                if ($best) {
                    $this->move($actor, $c->public_id, $c->version, 'assign', $department->id, $best->user_id);
                    $best->touch();
                    $count++;
                }
            }

            return $count;
        });
    }

    public function escalate(User $actor): int
    {
        $this->manage($actor);
        $count = 0;
        foreach (Conversation::whereIn('channel_account_id', app(ChannelAccess::class)->ids($actor))->where('state', '!=', 'closed')->whereNull('escalated_at')->where(fn ($q) => $q->where(fn ($q) => $q->whereNull('first_response_at')->where('response_due_at', '<=', now()))->orWhere('resolution_due_at', '<=', now()))->get() as $c) {
            DB::transaction(function () use ($c, $actor, &$count): void {
                $row = Conversation::whereKey($c->id)->lockForUpdate()->firstOrFail();
                if ($row->escalated_at) {
                    return;
                }$target = $row->department_id ? Department::findOrFail($row->department_id)->escalation_department_id : null;
                $from = $row->assigned_user_id;
                $row->update(['escalated_at' => now(), 'priority' => 3, 'version' => $row->version + 1, ...($target ? ['department_id' => $target, 'assigned_user_id' => null] : [])]);
                WorkspaceChange::create(['channel_account_id' => $row->channel_account_id, 'conversation_id' => $row->id, 'kind' => 'sla.escalated']);
                AssignmentEvent::create(['conversation_id' => $row->id, 'actor_id' => $actor->id, 'kind' => 'sla.escalated', 'from_user_id' => $from, 'department_id' => $row->department_id]);
                $count++;
            });
        }

        return $count;
    }

    private function assertOperator(Department $d, Conversation $c, int $user): void
    {
        $m = DepartmentMember::where('department_id', $d->id)->where('user_id', $user)->where('is_active', true)->where('available', true)->first();
        $u = User::whereKey($user)->lockForUpdate()->first();
        abort_unless($m !== null && $u !== null && app(TenantContext::class)->permits($u, 'messages.submit') && app(ChannelAccess::class)->allows($u, $c->channel_account_id), 422, 'operator_unavailable');
        // Fetch rows under lock; aggregate COUNT does not lock individual assignments.
        $assigned = Conversation::where('assigned_user_id', $user)->where('id', '!=', $c->id)->whereIn('state', ['open', 'waiting'])->lockForUpdate()->get(['id']);
        $load = 0;
        foreach ($assigned as $assignment) {
            $load++;
        }
        abort_if($load >= $m->capacity, 422, 'operator_at_capacity');
    }

    private function isOpen(Department $d): bool
    {
        $now = now($d->timezone);

        return in_array($now->isoWeekday(), $d->schedule['days'], true) && $now->format('H:i') >= $d->schedule['start'] && $now->format('H:i') < $d->schedule['end'];
    }

    private function manage(User $actor): void
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'conversations.manage'), 403);
    }
}
