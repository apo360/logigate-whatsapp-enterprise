<?php

namespace Tests\Feature\Operations;

use App\Application\Crm\Consents;
use App\Application\Crm\ContactAccess;
use App\Application\Crm\Crm;
use App\Application\Support\ServiceDesk;
use App\Models\ChannelGrant;
use App\Models\Contact;
use App\Models\CrmEvent;
use App\Models\CrmStage;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class CrmTest extends OperationsTestCase
{
    public function test_contact_company_lead_and_private_fields_are_encrypted(): void
    {
        $c = $this->contact();
        $s = app(Crm::class);
        $company = $s->company($this->actor, 'EMPRESA PRIVADA', 'REF PRIVADA');
        $s->linkCompany($this->actor, $c->public_id, $company->public_id);
        $lead = $s->lead($this->actor, $c->public_id, 'LEAD PRIVADO');
        $this->assertSame($company->id, $c->refresh()->crm_company_id);
        foreach ([['contacts', 'name', 'Contacto comercial ficticio'], ['crm_companies', 'name', 'EMPRESA PRIVADA'], ['crm_leads', 'title', 'LEAD PRIVADO']] as [$t,$field,$value]) {
            $this->assertStringNotContainsString($value, DB::table($t)->value($field));
        }$this->assertSame($this->actor->id, $c->created_by);
    }

    public function test_pipeline_moves_are_versioned_and_cannot_use_other_pipeline_stage(): void
    {
        $c = $this->contact();
        $s = app(Crm::class);
        $p = $s->pipeline($this->actor, 'Comercial', [['name' => 'Novo', 'probability' => 10], ['name' => 'Proposta', 'probability' => 80]]);
        $o = $s->opportunity($this->actor, ['contact' => $c->public_id, 'pipeline' => $p->public_id, 'title' => 'Oportunidade', 'amount_cents' => 10000, 'currency' => 'AOA']);
        $stage = CrmStage::where('crm_pipeline_id', $p->id)->orderByDesc('position')->first();
        $s->move($this->actor, $o->public_id, $stage->public_id, 1, 'won');
        $this->assertSame('won', $o->refresh()->state);
        $this->assertSame(2, $o->version);
        $this->expectException(HttpException::class);
        $s->move($this->actor, $o->public_id, $stage->public_id, 1);
    }

    public function test_wrong_pipeline_stage_is_not_visible(): void
    {
        $c = $this->contact();
        $s = app(Crm::class);
        $stages = [['name' => 'A', 'probability' => 10], ['name' => 'B', 'probability' => 50]];
        $p = $s->pipeline($this->actor, 'P1', $stages);
        $p2 = $s->pipeline($this->actor, 'P2', $stages);
        $o = $s->opportunity($this->actor, ['contact' => $c->public_id, 'pipeline' => $p->public_id, 'title' => 'O', 'amount_cents' => 0, 'currency' => 'AOA']);
        $other = CrmStage::where('crm_pipeline_id', $p2->id)->first();
        $this->expectException(ModelNotFoundException::class);
        $s->move($this->actor, $o->public_id, $other->public_id, 1);
    }

    public function test_activities_are_assigned_completed_and_audited_without_body_in_event(): void
    {
        $c = $this->contact();
        $s = app(Crm::class);
        $a = $s->activity($this->actor, ['contact' => $c->public_id, 'assigned_user_id' => $this->actor->id, 'kind' => 'call', 'subject' => 'ASSUNTO PRIVADO', 'body' => 'CORPO PRIVADO', 'due_at' => now()->addDay()]);
        $s->complete($this->actor, $a->public_id);
        $this->assertNotNull($a->refresh()->completed_at);
        $this->assertStringNotContainsString('CORPO PRIVADO', CrmEvent::get()->toJson());
        $this->assertStringNotContainsString('ASSUNTO PRIVADO', DB::table('crm_activities')->value('subject'));
    }

    public function test_structured_segments_cannot_execute_arbitrary_queries(): void
    {
        $c = $this->contact();
        $s = app(Crm::class);
        $seg = $s->segment($this->actor, 'Interesse', ['tag' => 'interessado', 'suppressed' => false]);
        $this->assertSame([$c->id], $s->audience($this->actor, $seg));
        $this->expectException(HttpException::class);
        $s->segment($this->actor, 'SQL', ['sql' => 'DROP TABLE contacts']);
    }

    public function test_private_department_contacts_are_not_exposed_by_crm_search(): void
    {
        $c = $this->receive();
        $d = $this->department();
        $u = $this->member();
        ChannelGrant::create(['user_id' => $u->id, 'channel_account_id' => $c->channel_account_id]);
        app(ServiceDesk::class)->move($this->actor, $c->public_id, $c->version, 'queue', $d->id);
        $this->assertSame(0, app(ContactAccess::class)->query($u)->count());
    }

    public function test_other_tenant_cannot_access_contact_or_activity(): void
    {
        $c = $this->contact();
        [$t,$u] = $this->organization('Other');
        app(TenantContext::class)->set($t->id);
        $this->expectException(ModelNotFoundException::class);
        app(ContactAccess::class)->get($u, $c->public_id);
    }

    public function test_phone_cannot_be_reassigned_after_conversation_history_exists(): void
    {
        $conversation = $this->receive();
        $c = Contact::findOrFail($conversation->contact_id);
        $this->expectException(HttpException::class);
        app(Crm::class)->contact($this->actor, ['name' => 'Outro', 'phone' => '15550000009', 'tags' => []], $c->public_id);
    }

    public function test_consent_ledger_has_explicit_evidence_versions_and_no_mutation(): void
    {
        $c = $this->contact();
        $s = app(Consents::class);
        $a = $s->record($this->actor, $c->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-OPTIN-1');
        $b = $s->record($this->actor, $c->public_id, $this->sender->id, 'marketing', 'revoked', 'CASE-OPTIN-2');
        $this->assertSame(2, $b->version);
        $this->assertSame($b->id, $s->latest($c->id, $this->sender->id, 'marketing')->id);
        $this->assertStringNotContainsString('CASE-OPTIN-1', DB::table('contact_consents')->get()->toJson());
        $this->expectException(\LogicException::class);
        $a->update(['state' => 'revoked']);
    }

    public function test_viewer_cannot_change_commercial_data(): void
    {
        $u = $this->member('viewer');
        $this->expectException(HttpException::class);
        app(Crm::class)->contact($u, ['name' => 'X', 'phone' => '15550000008', 'tags' => []]);
    }
}
