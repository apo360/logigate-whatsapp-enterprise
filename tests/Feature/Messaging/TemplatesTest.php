<?php

namespace Tests\Feature\Messaging;

use App\Application\Messaging\Connections;
use App\Application\Messaging\Templates;
use App\Models\ChannelAccount;
use App\Models\ChannelCredential;
use App\Models\TemplateOperation;
use App\Models\TemplateVersion;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\MessagingTestCase;

class TemplatesTest extends MessagingTestCase
{
    public function test_sync_deduplicates_and_versions_changes(): void
    {
        $this->fakeHttp(['*' => Http::response(['data' => [$this->definition()]])]);
        app(Templates::class)->sync($this->sender);
        $this->assertSame(1, TemplateVersion::count());
        $this->fakeHttp(['*' => Http::response(['data' => [$this->definition('PAUSED')]])]);
        app(Templates::class)->sync($this->sender);
        $this->assertSame(2, TemplateVersion::count());
        $this->assertSame('APPROVED', TemplateVersion::oldest('id')->first()->status);
        $this->assertSame(2, $this->template->refresh()->revision);
    }

    public function test_cursor_is_used_on_fixed_host_and_next_url_is_not_followed(): void
    {
        $this->fakeHttp(['*' => Http::response(['data' => [], 'paging' => ['cursors' => ['after' => 'opaque-next'], 'next' => 'https://evil.example.test/?access_token=secret']])]);
        $result = app(Templates::class)->sync($this->sender, 'opaque-current');
        $this->assertSame('opaque-next', $result['next_cursor']);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_starts_with($r->url(), 'https://graph.facebook.com/') && $r['after'] === 'opaque-current');
    }

    public function test_malformed_page_never_partially_imports(): void
    {
        $good = $this->definition('REJECTED');
        $this->fakeHttp(['*' => Http::response(['data' => [$good, ['id' => 'bad']]])]);
        try {
            app(Templates::class)->sync($this->sender);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(502, $e->getStatusCode());
        }
        $this->assertSame(1, TemplateVersion::count());
    }

    public function test_creation_uses_durable_operation_and_never_reposts(): void
    {
        $this->fakeHttp(['*' => Http::response(['id' => '333333', 'status' => 'PENDING'])]);
        $input = ['name' => 'fictional_notice', 'language' => 'pt_PT', 'body' => 'Aviso fictício.'];
        $a = app(Templates::class)->create($this->sender, $input);
        $b = app(Templates::class)->create($this->sender, $input);
        $this->assertSame($a->id, $b->id);
        $this->assertSame('accepted', $a->state);
        Http::assertSentCount(1);
        $this->assertSame(1, TemplateOperation::count());
    }

    public function test_unknown_creation_is_not_repeated(): void
    {
        $this->fakeHttp(['*' => Http::response([], 503)]);
        $input = ['name' => 'uncertain_notice', 'language' => 'pt_PT', 'body' => 'Aviso fictício.'];
        $a = app(Templates::class)->create($this->sender, $input);
        app(Templates::class)->create($this->sender, $input);
        $this->assertSame('unknown', $a->state);
        Http::assertSentCount(1);
    }

    public function test_creation_with_conflicting_definition_is_rejected(): void
    {
        $this->fakeHttp(['*' => Http::response(['id' => '333333'])]);
        $input = ['name' => 'conflict_notice', 'language' => 'pt_PT', 'body' => 'Aviso A'];
        app(Templates::class)->create($this->sender, $input);
        $this->expectException(HttpException::class);
        app(Templates::class)->create($this->sender, array_replace($input, ['body' => 'Aviso B']));
    }

    public function test_same_waba_other_number_and_rotated_credentials_do_not_repeat_creation(): void
    {
        $this->fakeHttp(['*' => Http::response(['id' => '333333'])]);
        $input = ['name' => 'waba_notice', 'language' => 'pt_PT', 'body' => 'Aviso ficticio'];
        $first = app(Templates::class)->create($this->sender, $input);
        $other = ChannelAccount::create(['business_account_id' => $this->sender->business_account_id, 'name' => 'Second number', 'external_phone_id' => '77777777']);
        ChannelCredential::create(['channel_account_id' => $other->id, 'version' => 1, 'created_by' => $this->actor->id, 'access_token' => 'fictional-second-token']);
        app(Connections::class)->bind($other, $this->providerApp);
        $second = app(Templates::class)->create($other, $input);
        $this->assertSame($first->id, $second->id);
        Http::assertSentCount(1);
    }

    public function test_version_rows_are_immutable(): void
    {
        $this->expectException(\LogicException::class);
        TemplateVersion::first()->update(['status' => 'PAUSED']);
    }

    public function test_json_key_order_and_numeric_id_encoding_do_not_create_false_revisions(): void
    {
        $row = array_reverse($this->definition(), true);
        $row['id'] = 222222;
        $row['components'][0] = array_reverse($row['components'][0], true);
        $this->fakeHttp(['*' => Http::response(['data' => [$row]])]);
        app(Templates::class)->sync($this->sender);
        $this->assertSame(1, TemplateVersion::count());
        $this->assertSame(1, $this->template->refresh()->revision);
    }
}
