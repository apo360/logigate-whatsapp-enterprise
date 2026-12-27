<?php

namespace App\Application\Crm;

use App\Application\Automation\Flows;
use App\Models\Contact;
use App\Models\ContactSegment;
use App\Models\Conversation;
use App\Models\CrmActivity;
use App\Models\CrmCompany;
use App\Models\CrmEvent;
use App\Models\CrmLead;
use App\Models\CrmOpportunity;
use App\Models\CrmPipeline;
use App\Models\CrmStage;
use App\Models\Membership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class Crm
{
    /** @param array<string,mixed> $input */
    public function contact(User $actor, array $input, ?string $id = null): Contact
    {
        $this->manage($actor);
        $d = Validator::make($input, ['name' => 'required|string|max:150', 'phone' => ['required', 'regex:/^[1-9][0-9]{7,14}$/D'], 'tags' => 'present|array|max:20', 'tags.*' => ['string', 'regex:/^[a-z0-9_\-]{1,32}$/D'], 'custom_fields' => 'nullable|array|max:20'])->validate();
        foreach ($d['custom_fields'] ?? [] as $key => $value) {
            abort_unless(preg_match('/^[a-z][a-z0-9_]{0,31}$/D', (string) $key) && (is_string($value) || is_int($value) || is_bool($value)) && strlen((string) $value) <= 250, 422, 'invalid_custom_field');
        }
        $hash = hash_hmac('sha256', $d['phone'], (string) config('app.key'));

        return DB::transaction(function () use ($actor, $d, $id, $hash): Contact {
            $c = $id ? app(ContactAccess::class)->get($actor, $id) : Contact::where('phone_hash', $hash)->first();
            if ($c) {
                app(ContactAccess::class)->get($actor, $c->public_id);
                abort_if($c->phone_hash !== $hash && Conversation::where('contact_id', $c->id)->exists(), 422, 'phone_change_requires_new_contact');
                $c->update([...$d, 'phone_hash' => $hash]);
            } else {
                $c = Contact::create([...$d, 'phone_hash' => $hash, 'created_by' => $actor->id, 'suppressed' => false]);
            }$this->event($c, $actor, 'contact.saved');

            return $c;
        });
    }

    public function lead(User $actor, string $contact, string $title): CrmLead
    {
        $this->manage($actor);
        abort_unless(strlen($title) > 0 && mb_strlen($title) <= 150, 422);
        $c = app(ContactAccess::class)->get($actor, $contact);

        return DB::transaction(function () use ($actor, $c, $title): CrmLead {
            $lead = CrmLead::create(['contact_id' => $c->id, 'title' => $title, 'created_by' => $actor->id, 'state' => 'open']);
            $this->event($c, $actor, 'lead.created', ['lead_id' => $lead->public_id]);

            return $lead;
        });
    }

    /** @param list<array{name:string,probability:int}> $stages */
    public function pipeline(User $actor, string $name, array $stages): CrmPipeline
    {
        $this->manage($actor);
        abort_unless(strlen($name) > 0 && mb_strlen($name) <= 100 && count($stages) >= 2 && count($stages) <= 12, 422);

        return DB::transaction(function () use ($name, $stages): CrmPipeline {
            $p = CrmPipeline::create(['name' => $name]);
            foreach ($stages as $position => $s) {
                Validator::make($s, ['name' => 'required|string|max:100', 'probability' => 'required|integer|min:0|max:100'])->validate();
                CrmStage::create(['crm_pipeline_id' => $p->id, 'position' => $position, 'name' => $s['name'], 'probability' => $s['probability']]);
            }

            return $p;
        });
    }

    /** @param array<string,mixed> $input */
    public function opportunity(User $actor, array $input): CrmOpportunity
    {
        $this->manage($actor);
        $d = Validator::make($input, ['contact' => 'required|ulid', 'pipeline' => 'required|ulid', 'title' => 'required|string|max:150', 'amount_cents' => 'required|integer|min:0|max:100000000000', 'currency' => 'required|in:AOA,USD'])->validate();
        $c = app(ContactAccess::class)->get($actor, $d['contact']);
        $p = CrmPipeline::where('public_id', $d['pipeline'])->firstOrFail();
        $stage = CrmStage::where('crm_pipeline_id', $p->id)->orderBy('position')->firstOrFail();

        return DB::transaction(function () use ($actor, $d, $c, $p, $stage): CrmOpportunity {
            $o = CrmOpportunity::create(['contact_id' => $c->id, 'crm_pipeline_id' => $p->id, 'crm_stage_id' => $stage->id, 'title' => $d['title'], 'amount_cents' => $d['amount_cents'], 'currency' => $d['currency'], 'state' => 'open', 'version' => 1]);
            $this->event($c, $actor, 'opportunity.created', ['opportunity_id' => $o->public_id]);

            return $o;
        });
    }

    public function move(User $actor, string $id, string $stage, int $version, string $state = 'open'): CrmOpportunity
    {
        $this->manage($actor);
        abort_unless(in_array($state, ['open', 'won', 'lost'], true), 422);

        return DB::transaction(function () use ($actor, $id, $stage, $version, $state): CrmOpportunity {
            $o = CrmOpportunity::where('public_id', $id)->lockForUpdate()->firstOrFail();
            $c = Contact::findOrFail($o->contact_id);
            app(ContactAccess::class)->get($actor, $c->public_id);
            abort_unless($o->version === $version, 409, 'opportunity_changed');
            $s = CrmStage::where('public_id', $stage)->where('crm_pipeline_id', $o->crm_pipeline_id)->firstOrFail();
            $old = $o->crm_stage_id;
            $o->update(['crm_stage_id' => $s->id, 'state' => $state, 'version' => $o->version + 1]);
            app(Flows::class)->trigger('lead.stage_changed', $c, null, $o->public_id.':'.$o->version);
            $this->event($c, $actor, 'opportunity.moved', ['opportunity_id' => $o->public_id, 'from_stage' => $old, 'to_stage' => $s->id, 'state' => $state]);

            return $o;
        });
    }

    /** @param array<string,mixed> $input */
    public function activity(User $actor, array $input): CrmActivity
    {
        $this->manage($actor);
        $d = Validator::make($input, ['contact' => 'required|ulid', 'assigned_user_id' => 'required|integer', 'kind' => 'required|in:task,call,meeting,reminder', 'subject' => 'required|string|max:150', 'body' => 'nullable|string|max:4096', 'due_at' => 'required|date'])->validate();
        $c = app(ContactAccess::class)->get($actor, $d['contact']);
        abort_unless(Membership::where('user_id', $d['assigned_user_id'])->where('tenant_id', $c->tenant_id)->where('is_active', true)->exists(), 422, 'assignee_not_member');

        return DB::transaction(function () use ($c, $actor, $d): CrmActivity {
            $a = CrmActivity::create(['contact_id' => $c->id, 'assigned_user_id' => $d['assigned_user_id'], 'kind' => $d['kind'], 'subject' => $d['subject'], 'body' => $d['body'] ?? null, 'due_at' => $d['due_at']]);
            $this->event($c, $actor, 'activity.created', ['activity_id' => $a->public_id]);

            return $a;
        });
    }

    public function complete(User $actor, string $id): void
    {
        $this->manage($actor);
        $a = CrmActivity::where('public_id', $id)->firstOrFail();
        $c = Contact::findOrFail($a->contact_id);
        app(ContactAccess::class)->get($actor, $c->public_id);
        DB::transaction(function () use ($actor, $a, $c): void {
            $a->update(['completed_at' => $a->completed_at ?? now()]);
            $this->event($c, $actor, 'activity.completed', ['activity_id' => $a->public_id]);
        });
    }

    /** @param array<string,mixed> $criteria */
    public function segment(User $actor, string $name, array $criteria): ContactSegment
    {
        $this->manage($actor);
        abort_unless(strlen($name) > 0 && mb_strlen($name) <= 100 && array_diff(array_keys($criteria), ['tag', 'suppressed', 'lead_state']) === [], 422, 'invalid_segment');
        Validator::make($criteria, ['tag' => ['nullable', 'regex:/^[a-z0-9_\-]{1,32}$/D'], 'suppressed' => 'nullable|boolean', 'lead_state' => 'nullable|in:open,qualified,lost'])->validate();

        return ContactSegment::create(['name' => $name, 'criteria' => $criteria]);
    }

    /**
     * @return list<int> */
    public function audience(User $actor, ContactSegment $segment): array
    {
        $q = app(ContactAccess::class)->query($actor);
        $d = $segment->criteria;
        if (isset($d['suppressed'])) {
            $q->where('suppressed', (bool) $d['suppressed']);
        }if (isset($d['lead_state'])) {
            $q->whereIn('id', CrmLead::where('state', $d['lead_state'])->select('contact_id'));
        }
        if (isset($d['tag'])) {
            $q->whereJsonContains('tags', $d['tag']);
        }
        $contacts = $q->orderBy('id')->limit(1001)->get();
        abort_if($contacts->count() > 1000, 422, 'refine_segment');

        return $contacts->pluck('id')->all();
    }

    public function company(User $actor, string $name, ?string $reference = null): CrmCompany
    {
        $this->manage($actor);
        abort_unless(strlen($name) > 0 && mb_strlen($name) <= 150 && ($reference === null || mb_strlen($reference) <= 100), 422);

        return CrmCompany::create(['name' => $name, 'reference' => $reference]);
    }

    public function linkCompany(User $actor, string $contact, string $company): void
    {
        $this->manage($actor);
        $c = app(ContactAccess::class)->get($actor, $contact);
        $company = CrmCompany::where('public_id', $company)->firstOrFail();
        $c->update(['crm_company_id' => $company->id]);
    }

    public function leadState(User $actor, string $id, string $state): void
    {
        $this->manage($actor);
        abort_unless(in_array($state, ['open', 'qualified', 'lost'], true), 422);
        $lead = CrmLead::where('public_id', $id)->firstOrFail();
        $contact = Contact::findOrFail($lead->contact_id);
        app(ContactAccess::class)->get($actor, $contact->public_id);
        DB::transaction(function () use ($actor, $lead, $contact, $state): void {
            $lead->update(['state' => $state]);
            $this->event($contact, $actor, 'lead.state_changed', ['lead_id' => $lead->public_id, 'state' => $state]);
            app(Flows::class)->trigger('lead.stage_changed', $contact, null, $lead->public_id.':'.$state.':'.$lead->updated_at->getTimestamp());
        });
    }

    /** @param array<string,mixed> $metadata */
    private function event(Contact $c, User $actor, string $kind, array $metadata = []): void
    {
        CrmEvent::create(['contact_id' => $c->id, 'actor_id' => $actor->id, 'kind' => $kind, 'metadata' => $metadata]);
    }

    private function manage(User $actor): void
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'crm.manage'), 403);
    }
}
