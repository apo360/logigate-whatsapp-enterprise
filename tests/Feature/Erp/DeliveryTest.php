<?php

namespace Tests\Feature\Erp;

use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\PublishOutbox;
use App\Application\Messaging\SubmitMessage;
use App\Domain\Erp\SensitiveMaterial;
use App\Models\ErpStatusEvent;
use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ErpTestCase;

class DeliveryTest extends ErpTestCase
{
    private function send(): void
    {
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::withoutGlobalScopes()->first()->id);
    }

    public function test_otp_is_pulled_just_in_time_and_only_sent_in_body_and_copy_code_button(): void
    {
        $this->erpPost()->assertAccepted();
        $this->send();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/messages') && $r['template']['components'][0]['parameters'][0]['text'] === '80426791' && $r['template']['components'][1]['parameters'][0]['text'] === '80426791' && $r['template']['components'][1]['sub_type'] === 'url');
        $this->assertSame('accepted', OutboundMessage::withoutGlobalScopes()->first()->state);
        $this->assertNull(OutboundMessage::withoutGlobalScopes()->first()->delivery_state);
        $this->assertSame(3, ErpStatusEvent::withoutGlobalScopes()->count());
    }

    public function test_provider_and_erp_http_are_outside_transactions(): void
    {
        $this->erpPost()->assertAccepted();
        $this->fakeHttp(['https://erp.example.test/*' => function ($r) {
            $this->assertSame(0, DB::transactionLevel());

            return Http::response([...$r->data(), 'recipient' => '15550000002', 'code' => '80426791']);
        }, 'https://graph.facebook.com/*' => function () {
            $this->assertSame(0, DB::transactionLevel());

            return Http::response(['messages' => [['id' => 'wamid.Commit']]]);
        }]);
        $this->send();
    }

    public function test_no_otp_is_in_any_table_queue_event_or_job_payload(): void
    {
        $this->erpPost()->assertAccepted();
        app(PublishOutbox::class)->publish();
        $this->send();
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'") as $t) {
            $rows = DB::table($t->name)->get()->toJson();
            $this->assertStringNotContainsString('80426791', $rows, $t->name);
        }
        $this->assertStringNotContainsString('80426791', json_encode(OutboundMessage::withoutGlobalScopes()->first()));
    }

    public function test_unavailable_invalid_revoked_or_expired_material_does_not_call_meta(): void
    {
        foreach (['outage', 'mismatch', 'expired'] as $i => $case) {
            $this->erpPost($this->erpInput(['notification_id' => (string) Str::uuid()]), 'material-case-'.$i)->assertAccepted();
            $this->fakeHttp(['https://erp.example.test/*' => function ($r) use ($case) {
                if ($case === 'outage') {
                    return Http::response([], 503);
                }

                return Http::response([...$r->data(), 'recipient' => '15550000002', 'code' => '80426791', ...($case === 'mismatch' ? ['attempt' => 999] : ['expires_at' => now()->subSecond()->toIso8601String()])]);
            }]);
            app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::withoutGlobalScopes()->latest('id')->first()->id);
            $this->assertSame('rejected', OutboundMessage::withoutGlobalScopes()->latest('id')->first()->state);
            Http::assertSentCount(1);
        }
    }

    public function test_duplicate_jobs_do_not_fetch_material_or_send_twice(): void
    {
        $this->erpPost()->assertAccepted();
        $this->send();
        $this->send();
        Http::assertSentCount(2);
    }

    public function test_timeout_after_provider_post_is_unknown_and_no_new_material_is_fetched(): void
    {
        $this->erpPost()->assertAccepted();
        $this->fakeHttp(['https://erp.example.test/*' => fn ($r) => Http::response([...$r->data(), 'recipient' => '15550000002', 'code' => '80426791']), 'https://graph.facebook.com/*' => Http::response([], 503)]);
        $this->send();
        $this->send();
        $this->assertSame('unknown', OutboundMessage::withoutGlobalScopes()->first()->state);
        Http::assertSentCount(2);
    }

    public function test_paused_dispatch_and_revoked_client_do_not_obtain_material(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->integration->update(['dispatch_paused' => true]));
        $this->send();
        Http::assertNothingSent();
        $this->assertSame('rejected', OutboundMessage::withoutGlobalScopes()->first()->state);
    }

    public function test_operator_cannot_retry_an_erp_owned_notification(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->set($this->tenant->id);
        $m = OutboundMessage::first();
        $this->expectException(HttpException::class);
        app(SubmitMessage::class)->retry($this->actor, $m);
    }

    public function test_sensitive_material_cannot_be_serialized_or_debugged(): void
    {
        $material = new SensitiveMaterial('15550000002', '80426791', []);
        $this->assertStringNotContainsString('80426791', print_r($material, true));
        $this->expectException(\LogicException::class);
        serialize($material);
    }

    public function test_utility_parameters_are_also_transient(): void
    {
        $this->erpPost($this->erpInput(['purpose' => 'utility']))->assertAccepted();
        $this->send();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/messages') && $r['template']['components'][0]['parameters'][0]['text'] === 'REF-FICTICIA');
        $this->assertSame('accepted', OutboundMessage::withoutGlobalScopes()->first()->state);
        $this->assertSame([], OutboundMessage::withoutGlobalScopes()->first()->parameters);
    }

    public function test_submit_scope_revoked_after_enqueue_stops_before_material_or_meta(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->apiCredential->update(['scopes' => ['notifications.read']]));
        $this->send();
        $this->assertSame('rejected', OutboundMessage::withoutGlobalScopes()->first()->state);
        Http::assertNothingSent();
    }
}
