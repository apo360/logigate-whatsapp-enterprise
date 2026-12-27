<?php

namespace App\Application\Automation;

use App\Application\Crm\ContactAccess;
use App\Application\Inbox\ChannelAccess;
use App\Models\AutomationFlow;
use App\Models\AutomationRun;
use App\Models\AutomationVersion;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\User;
use App\Support\AutomationContext;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class Flows
{
    /** @param array<string,mixed> $definition */
    public function create(User $actor, string $name, string $trigger, array $definition): AutomationFlow
    {
        $this->can($actor);
        abort_unless(strlen($name) > 0 && mb_strlen($name) <= 100 && in_array($trigger, ['manual', 'inbound', 'conversation.closed', 'lead.stage_changed', 'scheduled'], true), 422);
        $this->validate($definition);

        return DB::transaction(function () use ($actor, $name, $trigger, $definition): AutomationFlow {
            $f = AutomationFlow::create(['name' => $name, 'trigger' => $trigger, 'created_by' => $actor->id, 'revision' => 1, 'state' => 'draft']);
            AutomationVersion::create(['automation_flow_id' => $f->id, 'revision' => 1, 'definition' => $definition]);

            return $f;
        });
    }

    public function state(User $actor, string $id, string $state): void
    {
        $this->can($actor);
        abort_unless(in_array($state, ['active', 'paused'], true), 422);
        AutomationFlow::where('public_id', $id)->firstOrFail()->update(['state' => $state]);
    }

    /** @param array<string,mixed> $definition */
    public function validate(array $definition): void
    {
        abort_unless(array_diff(array_keys($definition), ['conditions', 'steps']) === [], 422, 'invalid_flow');
        Validator::make($definition, ['conditions' => 'present|array|max:3', 'steps' => 'required|array|list|min:1|max:20'])->validate();
        $conditions = $definition['conditions'];
        abort_unless(array_diff(array_keys($conditions), ['tag', 'department_id', 'suppressed']) === [], 422, 'invalid_condition');
        Validator::make($conditions, ['tag' => ['nullable', 'regex:/^[a-z0-9_\-]{1,32}$/D'], 'department_id' => 'nullable|integer', 'suppressed' => 'nullable|boolean'])->validate();
        foreach ($definition['steps'] as $step) {
            abort_unless(is_array($step) && isset($step['type']), 422);
            $allowed = match ($step['type']) {
                'tag' => ['type', 'value'],'note','reply','activity' => ['type', 'text'],'wait' => ['type', 'seconds'],'assign' => ['type', 'department_id'],'template' => ['type', 'template', 'parameters'],'webhook' => ['type', 'connector'],'close','stop' => ['type'],default => []
            };
            abort_unless($allowed !== [] && array_diff(array_keys($step), $allowed) === [], 422, 'unsupported_action');
            Validator::make($step, ['value' => ['required_if:type,tag', 'regex:/^[a-z0-9_\-]{1,32}$/D'], 'text' => 'required_if:type,note,reply,activity|string|max:4096', 'seconds' => 'required_if:type,wait|integer|min:1|max:604800', 'department_id' => 'required_if:type,assign|integer', 'template' => 'required_if:type,template|ulid', 'parameters' => 'required_if:type,template|array|list|max:20', 'parameters.*' => 'string|max:1024', 'connector' => 'required_if:type,webhook|ulid'])->validate();
        }
    }

    public function start(User $actor, string $flow, string $contact, ?string $conversation, string $event, ?string $when = null): AutomationRun
    {
        $this->can($actor);
        $f = AutomationFlow::where('public_id', $flow)->firstOrFail();
        $c = app(ContactAccess::class)->get($actor, $contact);
        $conv = $conversation ? app(ChannelAccess::class)->conversation($actor, $conversation) : null;
        abort_unless(! $conv || $conv->contact_id === $c->id, 422);

        return $this->enqueue($f, $c, $conv, $event, $when);
    }

    public function trigger(string $trigger, Contact $contact, ?Conversation $conversation, string $event): void
    {
        if (app(AutomationContext::class)->depth() >= 3) {
            return;
        }
        foreach (AutomationFlow::where('trigger', $trigger)->where('state', 'active')->limit(20)->get() as $f) {
            $this->enqueue($f, $contact, $conversation, $event, null);
        }
    }

    private function enqueue(AutomationFlow $f, Contact $c, ?Conversation $conversation, string $event, ?string $when): AutomationRun
    {
        abort_unless($f->state === 'active' && strlen($event) > 0 && strlen($event) <= 150, 422);
        $v = AutomationVersion::where('automation_flow_id', $f->id)->where('revision', $f->revision)->firstOrFail();

        $run = AutomationRun::firstOrCreate(['automation_version_id' => $v->id, 'event_hash' => hash('sha256', $event)], ['contact_id' => $c->id, 'conversation_id' => $conversation?->id, 'depth' => app(AutomationContext::class)->depth(), 'cursor' => 0, 'state' => 'pending', 'run_at' => $when ?? now()]);
        abort_unless($run->contact_id === $c->id && $run->conversation_id === $conversation?->id, 409, 'event_context_conflict');

        return $run;
    }

    private function can(User $u): void
    {
        abort_unless(app(TenantContext::class)->permits($u, 'automations.manage'), 403);
    }
}
