<?php

namespace App\Application\Campaigns;

use App\Application\Crm\Consents;
use App\Application\Crm\ContactAccess;
use App\Application\Crm\Crm;
use App\Application\Inbox\ChannelAccess;
use App\Application\Messaging\Connections;
use App\Application\Messaging\Templates;
use App\Models\Campaign;
use App\Models\CampaignApproval;
use App\Models\CampaignCost;
use App\Models\CampaignRecipient;
use App\Models\ChannelAccount;
use App\Models\Contact;
use App\Models\ContactSegment;
use App\Models\MessageAttempt;
use App\Models\MessageOutbox;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\TemplateVersion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class Campaigns
{
    /** @param array<string,mixed> $input */
    public function create(User $actor, array $input): Campaign
    {
        $this->can($actor, 'campaigns.manage');
        $d = Validator::make($input, ['name' => 'required|string|max:100', 'channel' => 'required|ulid', 'segment' => 'required|ulid', 'template' => 'required|ulid', 'parameters' => 'present|array|list|max:20', 'parameters.*' => 'required|string|max:1024', 'excluded_contacts' => 'present|array|list|max:100', 'excluded_contacts.*' => 'integer', 'budget_cents' => 'required|integer|min:1|max:100000000', 'unit_cost_cents' => 'required|integer|min:1|max:100000', 'currency' => 'required|in:AOA,USD', 'scheduled_at' => 'required|date'])->validate();
        $channel = ChannelAccount::where('public_id', $d['channel'])->firstOrFail();
        app(ChannelAccess::class)->assert($actor, $channel->id);
        $segment = ContactSegment::where('public_id', $d['segment'])->firstOrFail();
        $t = MessageTemplate::where('public_id', $d['template'])->where('business_account_id', $channel->business_account_id)->firstOrFail();
        $v = TemplateVersion::where('message_template_id', $t->id)->where('revision', $t->revision)->firstOrFail();
        $this->template($v);
        app(Templates::class)->validateParameters($v, $d['parameters']);
        foreach ($d['excluded_contacts'] as $id) {
            Contact::findOrFail($id);
        }

        return Campaign::create(['name' => $d['name'], 'created_by' => $actor->id, 'channel_account_id' => $channel->id, 'contact_segment_id' => $segment->id, 'template_version_id' => $v->id, 'parameters' => $d['parameters'], 'excluded_contacts' => array_values(array_map('intval', $d['excluded_contacts'])), 'budget_cents' => $d['budget_cents'], 'unit_cost_cents' => $d['unit_cost_cents'], 'reserved_cents' => 0, 'currency' => $d['currency'], 'scheduled_at' => $d['scheduled_at'], 'state' => 'draft', 'revision' => 1]);
    }

    /** @return array{eligible:list<array<string,mixed>>,excluded:list<array<string,mixed>>,estimate_cents:int,hash:string} */
    public function preview(User $actor, Campaign $c): array
    {
        $this->can($actor, 'campaigns.view');
        app(ChannelAccess::class)->assert($actor, $c->channel_account_id);
        $creator = User::findOrFail($c->created_by);
        $ids = app(Crm::class)->audience($creator, ContactSegment::findOrFail($c->contact_segment_id));
        abort_if(count($ids) > (int) config('operations.campaign_audience_limit'), 422, 'audience_limit');
        $eligible = [];
        $excluded = [];
        foreach ($ids as $id) {
            $contact = Contact::findOrFail($id);
            app(ContactAccess::class)->get($actor, $contact->public_id);
            $consent = app(Consents::class)->latest($id, $c->channel_account_id, 'marketing');
            $reason = in_array($id, $c->excluded_contacts, true) ? 'Exclusão manual' : ($contact->suppressed ? 'Supressão global' : (! $consent || $consent->state !== 'granted' || $consent->phone_hash !== $contact->phone_hash ? 'Sem consentimento válido' : null));
            if ($reason) {
                $excluded[] = ['id' => $id, 'name' => $contact->name, 'reason' => $reason];
            } else {
                $eligible[] = ['id' => $id, 'name' => $contact->name, 'consent_id' => $consent->id, 'phone_hash' => $contact->phone_hash, 'parameters' => array_map(fn (string $p) => str_replace('{{contact.name}}', $contact->name, $p), $c->parameters)];
            }
        }

        return ['eligible' => $eligible, 'excluded' => $excluded, 'estimate_cents' => count($eligible) * $c->unit_cost_cents, 'hash' => hash_hmac('sha256', json_encode([$this->hash($c), $eligible, $excluded], JSON_THROW_ON_ERROR), (string) config('app.key'))];
    }

    public function approve(User $actor, string $id, ?string $previewHash = null): Campaign
    {
        $this->can($actor, 'campaigns.approve');

        return DB::transaction(function () use ($actor, $id, $previewHash): Campaign {
            $c = Campaign::where('public_id', $id)->lockForUpdate()->firstOrFail();
            app(ChannelAccess::class)->assert($actor, $c->channel_account_id);
            abort_unless($c->state === 'draft' && $c->created_by !== $actor->id, 422, 'independent_approval_required');
            app(ChannelAccess::class)->assert($actor, $c->channel_account_id);
            $this->template(TemplateVersion::findOrFail($c->template_version_id));
            if ($previewHash !== null) {
                abort_unless(hash_equals($this->preview($actor, $c)['hash'], $previewHash), 409, 'audience_changed');
            }
            $creator = User::findOrFail($c->created_by);
            $ids = app(Crm::class)->audience($creator, ContactSegment::findOrFail($c->contact_segment_id));
            abort_if(count($ids) > (int) config('operations.campaign_audience_limit'), 422, 'audience_limit');
            $eligible = [];
            foreach ($ids as $id) {
                $contact = Contact::findOrFail($id);
                app(ContactAccess::class)->get($actor, $contact->public_id);
                if (in_array($id, $c->excluded_contacts, true) || $contact->suppressed) {
                    continue;
                }$consent = app(Consents::class)->latest($id, $c->channel_account_id, 'marketing');
                if (! $consent || $consent->state !== 'granted' || $consent->phone_hash !== $contact->phone_hash) {
                    continue;
                }$parameters = array_map(fn (string $p) => str_replace('{{contact.name}}', $contact->name, $p), $c->parameters);
                app(Templates::class)->validateParameters(TemplateVersion::findOrFail($c->template_version_id), $parameters);
                $eligible[] = [$contact, $consent, $parameters];
            }
            abort_unless(count($eligible) > 0 && count($eligible) * $c->unit_cost_cents <= $c->budget_cents, 422, 'audience_empty_or_budget_exceeded');
            foreach ($eligible as [$contact,$consent,$parameters]) {
                CampaignRecipient::create(['campaign_id' => $c->id, 'contact_id' => $contact->id, 'contact_consent_id' => $consent->id, 'phone_hash' => $contact->phone_hash, 'parameters' => $parameters, 'state' => 'eligible']);
            }
            CampaignApproval::create(['campaign_id' => $c->id, 'revision' => $c->revision, 'approved_by' => $actor->id, 'definition_hash' => $this->hash($c), 'audience_count' => count($eligible)]);
            $c->update(['state' => 'approved']);

            return $c;
        });
    }

    public function state(User $actor, string $id, string $state): void
    {
        $this->can($actor, 'campaigns.manage');
        abort_unless(in_array($state, ['paused', 'approved', 'cancelled'], true), 422);
        DB::transaction(function () use ($actor, $id, $state): void {
            $c = Campaign::where('public_id', $id)->lockForUpdate()->firstOrFail();
            app(ChannelAccess::class)->assert($actor, $c->channel_account_id);
            abort_unless($c->state !== 'cancelled' && ($state !== 'approved' || CampaignApproval::where('campaign_id', $c->id)->where('revision', $c->revision)->exists()), 409);
            $c->update(['state' => $state]);
        });
    }

    public function prepare(User $actor, string $id): int
    {
        SimulationOnly::ensure();
        $this->can($actor, 'campaigns.manage');

        return DB::transaction(function () use ($actor, $id): int {
            Tenant::whereKey(app(TenantContext::class)->id())->lockForUpdate()->firstOrFail();
            $c = Campaign::where('public_id', $id)->lockForUpdate()->firstOrFail();
            app(ChannelAccess::class)->assert($actor, $c->channel_account_id);
            if (! in_array($c->state, ['approved', 'running'], true) || $c->scheduled_at->isFuture()) {
                return 0;
            }$approval = CampaignApproval::where('campaign_id', $c->id)->where('revision', $c->revision)->firstOrFail();
            abort_unless(hash_equals($approval->definition_hash, $this->hash($c)), 409, 'campaign_changed_after_approval');
            $v = TemplateVersion::findOrFail($c->template_version_id);
            $this->template($v);
            $t = MessageTemplate::findOrFail($v->message_template_id);
            $channel = ChannelAccount::findOrFail($c->channel_account_id);
            $connection = app(Connections::class)->current($channel);
            $creator = User::findOrFail($c->created_by);
            $count = 0;
            foreach (CampaignRecipient::where('campaign_id', $c->id)->where('state', 'eligible')->orderBy('id')->get() as $r) {
                $contact = Contact::whereKey($r->contact_id)->lockForUpdate()->firstOrFail();
                if (! $this->allowed($r)) {
                    $r->update(['state' => 'skipped', 'reason' => 'consent_or_policy_changed']);

                    continue;
                }
                $daily = CampaignRecipient::where('reserved_at', '>=', now()->startOfDay())->where('state', '!=', 'rejected')->count();
                $recent = CampaignRecipient::where('contact_id', $contact->id)->where('id', '!=', $r->id)->where('reserved_at', '>', now()->subDay())->whereNotIn('state', ['rejected', 'skipped'])->exists();
                if ($daily >= (int) config('operations.campaign_daily_limit') || $recent) {
                    $r->update(['state' => 'skipped', 'reason' => 'frequency_limit']);

                    continue;
                }
                abort_unless($c->reserved_cents + $c->unit_cost_cents <= $c->budget_cents, 422, 'budget_exceeded');
                $c->reserved_cents += $c->unit_cost_cents;
                $c->save();
                $key = hash('sha256', 'campaign|'.$c->public_id.'|'.$contact->public_id);
                $m = OutboundMessage::create(['channel_account_id' => $channel->id, 'message_template_id' => $t->id, 'submitted_by' => $creator->id, 'idempotency_hash' => $key, 'fingerprint' => $approval->definition_hash, 'recipient' => $contact->phone, 'parameters' => $r->parameters, 'state' => 'queued', 'attempt_number' => 1]);
                $a = MessageAttempt::create(['outbound_message_id' => $m->id, 'channel_connection_id' => $connection->id, 'template_version_id' => $v->id, 'number' => 1, 'state' => 'queued']);
                MessageOutbox::create(['message_attempt_id' => $a->id, 'state' => 'pending']);
                $r->update(['outbound_message_id' => $m->id, 'state' => 'queued', 'reserved_at' => now()]);
                CampaignCost::create(['campaign_recipient_id' => $r->id, 'amount_cents' => $c->unit_cost_cents, 'state' => 'held']);
                $count++;
            }$c->update(['state' => 'running']);

            return $count;
        });
    }

    public function allowed(CampaignRecipient $r): bool
    {
        $c = Campaign::findOrFail($r->campaign_id);
        $contact = Contact::findOrFail($r->contact_id);
        $latest = app(Consents::class)->latest($contact->id, $c->channel_account_id, 'marketing');
        $actor = User::find($c->created_by);
        $approval = CampaignApproval::where('campaign_id', $c->id)->where('revision', $c->revision)->first();

        return $approval !== null && hash_equals($approval->definition_hash, $this->hash($c)) && in_array($c->state, ['approved', 'running'], true) && $actor !== null && app(TenantContext::class)->permits($actor, 'campaigns.manage') && app(ChannelAccess::class)->allows($actor, $c->channel_account_id) && ! $contact->suppressed && $contact->phone_hash === $r->phone_hash && $latest !== null && $latest->id === $r->contact_consent_id && $latest->state === 'granted';
    }

    public function project(OutboundMessage $message): void
    {
        $r = CampaignRecipient::where('outbound_message_id', $message->id)->first();
        if (! $r) {
            return;
        }$r->update(['state' => $message->state]);
        $cost = CampaignCost::where('campaign_recipient_id', $r->id)->lockForUpdate()->first();
        if (! $cost) {
            return;
        }
        if ($message->state === 'rejected' && $cost->state === 'held') {
            $c = Campaign::whereKey($r->campaign_id)->lockForUpdate()->firstOrFail();
            $c->update(['reserved_cents' => max(0, $c->reserved_cents - $cost->amount_cents)]);
            $cost->update(['state' => 'released']);
        } elseif (in_array($message->state, ['accepted', 'unknown'], true)) {
            $cost->update(['state' => $message->state === 'accepted' ? 'spent' : 'held']);
        }
    }

    public function hash(Campaign $c): string
    {
        return hash('sha256', json_encode([$c->channel_account_id, $c->contact_segment_id, $c->template_version_id, $c->parameters, $c->excluded_contacts, $c->budget_cents, $c->unit_cost_cents, $c->currency, $c->scheduled_at->toIso8601String(), $c->revision], JSON_THROW_ON_ERROR));
    }

    private function template(TemplateVersion $v): void
    {
        $t = MessageTemplate::findOrFail($v->message_template_id);
        abort_unless($v->status === 'APPROVED' && $v->category === 'MARKETING' && $t->revision === $v->revision && count($v->components) === 1 && ($v->components[0]['type'] ?? null) === 'BODY' && is_string($v->components[0]['text'] ?? null), 422, 'marketing_template_not_sendable');
    }

    private function can(User $u, string $permission): void
    {
        abort_unless(app(TenantContext::class)->permits($u, $permission), 403);
    }
}
