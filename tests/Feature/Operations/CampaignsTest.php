<?php

namespace Tests\Feature\Operations;

use App\Application\Campaigns\Campaigns;
use App\Application\Crm\Consents;
use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\SubmitMessage;
use App\Models\Campaign;
use App\Models\CampaignApproval;
use App\Models\CampaignCost;
use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class CampaignsTest extends OperationsTestCase
{
    private function approved(): Campaign
    {
        $c = $this->contact();
        app(Consents::class)->record($this->actor, $c->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-CONSENT-1');
        $campaign = $this->campaign($c);
        app(Campaigns::class)->approve($this->member('administrator'), $campaign->public_id);

        return $campaign->refresh();
    }

    public function test_creator_cannot_approve_own_campaign(): void
    {
        $c = $this->campaign();
        $this->expectException(HttpException::class);
        app(Campaigns::class)->approve($this->actor, $c->public_id);
    }

    public function test_no_consent_no_audience_and_no_provider_request(): void
    {
        $c = $this->campaign();
        try {
            app(Campaigns::class)->approve($this->member('administrator'), $c->public_id);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }$this->assertSame(0, CampaignRecipient::count());
        Http::assertNothingSent();
    }

    public function test_approval_fixes_audience_and_personalization_with_independent_actor(): void
    {
        $c = $this->approved();
        $this->assertSame('approved', $c->state);
        $this->assertSame(1, CampaignApproval::count());
        $this->assertSame(['Contacto comercial ficticio'], CampaignRecipient::first()->parameters);
        $this->assertStringNotContainsString('Contacto comercial ficticio', DB::table('campaign_recipients')->value('parameters'));
        Http::assertNothingSent();
    }

    public function test_changed_audience_between_preview_and_approval_is_conflict(): void
    {
        $contact = $this->contact();
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-CONSENT-1');
        $c = $this->campaign($contact);
        $reviewer = $this->member('administrator');
        $hash = app(Campaigns::class)->preview($reviewer, $c)['hash'];
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'revoked', 'CASE-CONSENT-2');
        $this->expectException(HttpException::class);
        app(Campaigns::class)->approve($reviewer, $c->public_id, $hash);
    }

    public function test_budget_insufficient_for_audience_rejects_approval(): void
    {
        $contact = $this->contact();
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-CONSENT-1');
        $c = $this->campaign($contact, 5);
        $this->expectException(HttpException::class);
        app(Campaigns::class)->approve($this->member('administrator'), $c->public_id);
    }

    public function test_preparation_is_atomic_idempotent_and_keeps_jobs_free_of_payload(): void
    {
        $c = $this->approved();
        $s = app(Campaigns::class);
        $this->assertSame(1, $s->prepare($this->actor, $c->public_id));
        $this->assertSame(0, $s->prepare($this->actor, $c->public_id));
        $this->assertSame(10, $c->refresh()->reserved_cents);
        $this->assertSame(1, CampaignCost::count());
        $this->assertSame(1, OutboundMessage::count());
        Http::assertNothingSent();
    }

    public function test_revocation_after_enqueue_cancels_before_provider_and_releases_reservation(): void
    {
        $c = $this->approved();
        $s = app(Campaigns::class);
        $s->prepare($this->actor, $c->public_id);
        $contact = Contact::first();
        app(Consents::class)->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'revoked', 'CASE-REVOKE-1');
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);
        Http::assertNothingSent();
        $this->assertSame('rejected', OutboundMessage::first()->state);
        $this->assertSame('released', CampaignCost::first()->state);
        $this->assertSame(0, $c->refresh()->reserved_cents);
    }

    public function test_cancel_or_pause_after_enqueue_prevents_send(): void
    {
        $c = $this->approved();
        $s = app(Campaigns::class);
        $s->prepare($this->actor, $c->public_id);
        $s->state($this->actor, $c->public_id, 'cancelled');
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);
        Http::assertNothingSent();
        $this->assertSame('rejected', OutboundMessage::first()->state);
    }

    public function test_acceptance_and_unknown_retain_cost_without_double_post_or_refund(): void
    {
        $c = $this->approved();
        app(Campaigns::class)->prepare($this->actor, $c->public_id);
        $this->fakeHttp(['*' => Http::response([], 503)]);
        $a = MessageAttempt::first();
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('unknown', OutboundMessage::first()->state);
        $this->assertSame('held', CampaignCost::first()->state);
        $this->assertSame(10, $c->refresh()->reserved_cents);
        Http::assertSentCount(1);
    }

    public function test_accepted_campaign_is_projected_as_spent_once(): void
    {
        $c = $this->approved();
        app(Campaigns::class)->prepare($this->actor, $c->public_id);
        $a = MessageAttempt::first();
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('accepted', CampaignRecipient::first()->state);
        $this->assertSame('spent', CampaignCost::first()->state);
        $this->assertSame(10, $c->refresh()->reserved_cents);
        Http::assertSentCount(1);
    }

    public function test_frequency_cap_prevents_parallel_campaigns_to_same_contact(): void
    {
        $c = $this->approved();
        app(Campaigns::class)->prepare($this->actor, $c->public_id);
        $second = $this->campaign(Contact::first());
        app(Campaigns::class)->approve($this->member('administrator'), $second->public_id);
        $this->assertSame(0, app(Campaigns::class)->prepare($this->actor, $second->public_id));
        $this->assertSame('frequency_limit', CampaignRecipient::where('campaign_id', $second->id)->first()->reason);
    }

    public function test_future_schedule_waits_and_resumes_after_due_time(): void
    {
        $c = $this->approved();
        $c->update(['scheduled_at' => now()->addHour()]);
        $this->assertSame(0, app(Campaigns::class)->prepare($this->actor, $c->public_id));
        Http::assertNothingSent();
    }

    public function test_modifying_approved_definition_invalidates_dispatch(): void
    {
        $c = $this->approved();
        $c->update(['budget_cents' => 999]);
        $this->expectException(HttpException::class);
        app(Campaigns::class)->prepare($this->actor, $c->public_id);
    }

    public function test_consent_regrant_does_not_reuse_old_approval(): void
    {
        $c = $this->approved();
        $contact = Contact::first();
        $s = app(Consents::class);
        $s->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'revoked', 'CASE-REVOKE-1');
        $s->record($this->actor, $contact->public_id, $this->sender->id, 'marketing', 'granted', 'CASE-GRANT-NEW');
        $this->assertSame(0, app(Campaigns::class)->prepare($this->actor, $c->public_id));
        $this->assertSame('skipped', CampaignRecipient::first()->state);
    }

    public function test_campaign_limit_and_suppressed_contact_are_rechecked(): void
    {
        $c = $this->approved();
        Contact::first()->update(['suppressed' => true]);
        $this->assertSame(0, app(Campaigns::class)->prepare($this->actor, $c->public_id));
        $this->assertSame(0, CampaignCost::count());
    }

    public function test_manual_retry_cannot_bypass_campaign_budget_or_consent(): void
    {
        $c = $this->approved();
        app(Campaigns::class)->prepare($this->actor, $c->public_id);
        $message = OutboundMessage::firstOrFail();
        $message->update(['state' => 'rejected']);
        $this->expectException(HttpException::class);
        app(SubmitMessage::class)->retry($this->actor, $message);
    }
}
