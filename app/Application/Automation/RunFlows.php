<?php

namespace App\Application\Automation;

use App\Application\Crm\Consents;
use App\Application\Crm\ContactAccess;
use App\Application\Crm\Crm;
use App\Application\Inbox\ChannelAccess;
use App\Application\Inbox\Replies;
use App\Application\Messaging\SubmitMessage;
use App\Application\Support\ServiceDesk;
use App\Models\AutomationConnector;
use App\Models\AutomationFlow;
use App\Models\AutomationRun;
use App\Models\AutomationStep;
use App\Models\AutomationVersion;
use App\Models\AutomationWebhook;
use App\Models\ChannelAccount;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\OutboundMessage;
use App\Models\User;
use App\Support\AutomationContext;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RunFlows
{
    public function tick(int $limit = 100): int
    {
        SimulationOnly::ensure();
        $count = 0;
        foreach (AutomationRun::withoutGlobalScopes()->whereIn('state', ['pending', 'waiting'])->where('run_at', '<=', now())->orderBy('run_at')->limit(min(100, max(1, $limit)))->get(['id', 'tenant_id']) as $r) {
            $count += (int) app(TenantContext::class)->run($r->tenant_id, fn () => $this->step($r->id));
        }

        return $count;
    }

    public function step(int $id): bool
    {
        SimulationOnly::ensure();
        try {
            $depth = AutomationRun::findOrFail($id)->depth;

            return app(AutomationContext::class)->run($depth + 1, fn () => DB::transaction(function () use ($id): bool {
                $r = AutomationRun::whereKey($id)->lockForUpdate()->firstOrFail();
                if (! in_array($r->state, ['pending', 'waiting'], true) || $r->run_at->isFuture()) {
                    return false;
                }$v = AutomationVersion::findOrFail($r->automation_version_id);
                $f = AutomationFlow::findOrFail($v->automation_flow_id);
                if ($f->state !== 'active') {
                    return false;
                }if ($f->revision !== $v->revision) {
                    $r->update(['state' => 'cancelled']);

                    return true;
                }
                $actor = User::findOrFail($f->created_by);
                abort_unless(app(TenantContext::class)->permits($actor, 'automations.manage'), 403);
                $contact = Contact::findOrFail($r->contact_id);
                app(ContactAccess::class)->get($actor, $contact->public_id);
                $c = $r->conversation_id ? Conversation::findOrFail($r->conversation_id) : null;
                $d = $v->definition;
                $conditions = $d['conditions'];
                if ((isset($conditions['tag']) && ! in_array($conditions['tag'], $contact->tags, true)) || (isset($conditions['suppressed']) && $contact->suppressed !== (bool) $conditions['suppressed']) || (isset($conditions['department_id']) && $c?->department_id !== (int) $conditions['department_id'])) {
                    $r->update(['state' => 'completed']);

                    return true;
                }
                $action = $d['steps'][$r->cursor] ?? null;
                if (! $action) {
                    $r->update(['state' => 'completed']);

                    return true;
                }$kind = $action['type'];
                $step = AutomationStep::firstOrCreate(['automation_run_id' => $r->id, 'position' => $r->cursor], ['kind' => $kind]);
                if (! $step->wasRecentlyCreated) {
                    $r->update(['cursor' => $r->cursor + 1]);

                    return true;
                }
                if ($kind === 'tag') {
                    $contact->update(['tags' => array_values(array_unique([...$contact->tags, $action['value']]))]);
                } elseif ($kind === 'activity') {
                    app(Crm::class)->activity($actor, ['contact' => $contact->public_id, 'assigned_user_id' => $actor->id, 'kind' => 'task', 'subject' => $action['text'], 'due_at' => now()]);
                } elseif ($kind === 'note' || $kind === 'reply') {
                    abort_unless($c !== null, 422);
                    if ($kind === 'note') {
                        app(Replies::class)->note($actor, $c->public_id, $action['text']);
                    } else {
                        $reply = app(Replies::class)->queue($actor, $c->public_id, $action['text'], 'flow-'.$r->public_id.'-'.$r->cursor);
                        $step->update(['conversation_reply_id' => $reply->id]);
                    }
                } elseif ($kind === 'assign') {
                    abort_unless($c !== null, 422);
                    app(ServiceDesk::class)->move($actor, $c->public_id, $c->version, 'queue', (int) $action['department_id']);
                } elseif ($kind === 'close') {
                    abort_unless($c !== null, 422);
                    app(ServiceDesk::class)->move($actor, $c->public_id, $c->version, 'close');
                } elseif ($kind === 'template') {
                    abort_unless($c !== null && ! $contact->suppressed, 422);
                    $consent = app(Consents::class)->latest($contact->id, $c->channel_account_id, 'utility');
                    $window = $c->last_inbound_at && $c->last_inbound_at->gt(now()->subDay());
                    abort_unless($window || ($consent && $consent->state === 'granted' && $consent->phone_hash === $contact->phone_hash), 422, 'utility_consent_required');
                    $channel = ChannelAccount::findOrFail($c->channel_account_id);
                    $m = app(SubmitMessage::class)->submit($actor, ['idempotency_key' => 'flow-'.$r->public_id.'-'.$r->cursor, 'channel' => $channel->public_id, 'template' => $action['template'], 'recipient' => $contact->phone, 'parameters' => $action['parameters']]);
                    $step->update(['outbound_message_id' => $m->id, 'contact_consent_id' => $consent?->id]);
                } elseif ($kind === 'webhook') {
                    $connector = AutomationConnector::where('public_id', $action['connector'])->where('is_active', true)->firstOrFail();
                    $event = (string) Str::uuid();
                    AutomationWebhook::create(['automation_connector_id' => $connector->id, 'automation_step_id' => $step->id, 'event_id' => $event, 'payload' => ['event_id' => $event, 'type' => 'automation.step', 'run_id' => $r->public_id, 'contact_id' => $contact->public_id, 'conversation_id' => $c?->public_id], 'state' => 'pending', 'attempts' => 0]);
                }
                $next = $r->cursor + 1;
                $r->update(['cursor' => $next, 'state' => $kind === 'stop' || $next >= count($d['steps']) ? 'completed' : ($kind === 'wait' ? 'waiting' : 'pending'), 'run_at' => $kind === 'wait' ? now()->addSeconds((int) $action['seconds']) : now()]);

                return true;
            }));
        } catch (\Throwable) {
            AutomationRun::whereKey($id)->whereIn('state', ['pending', 'waiting'])->update(['state' => 'failed', 'error_code' => 'action_rejected']);

            return false;
        }
    }

    public function replyAllowed(AutomationStep $step): bool
    {
        $run = AutomationRun::findOrFail($step->automation_run_id);
        $version = AutomationVersion::findOrFail($run->automation_version_id);
        $flow = AutomationFlow::findOrFail($version->automation_flow_id);
        $actor = User::find($flow->created_by);

        return $flow->state === 'active' && $flow->revision === $version->revision && $actor !== null && app(TenantContext::class)->permits($actor, 'automations.manage');
    }

    public function allowed(AutomationStep $step, OutboundMessage $message): bool
    {
        $r = AutomationRun::findOrFail($step->automation_run_id);
        $v = AutomationVersion::findOrFail($r->automation_version_id);
        $f = AutomationFlow::findOrFail($v->automation_flow_id);
        $contact = Contact::findOrFail($r->contact_id);
        $actor = User::find($f->created_by);
        $c = $r->conversation_id ? Conversation::find($r->conversation_id) : null;
        if ($f->state !== 'active' || $f->revision !== $v->revision || $contact->suppressed || ! $actor || ! app(TenantContext::class)->permits($actor, 'automations.manage') || ! $c || ! app(ChannelAccess::class)->allows($actor, $c->channel_account_id) || hash_hmac('sha256', $message->recipient, (string) config('app.key')) !== $contact->phone_hash) {
            return false;
        }
        if ($c->last_inbound_at && $c->last_inbound_at->gt(now()->subDay())) {
            return true;
        }$consent = app(Consents::class)->latest($contact->id, $c->channel_account_id, 'utility');

        return $consent !== null && $consent->id === $step->contact_consent_id && $consent->state === 'granted' && $consent->phone_hash === $contact->phone_hash;
    }
}
