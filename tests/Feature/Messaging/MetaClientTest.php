<?php

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ProviderResult;
use App\Infrastructure\Messaging\MetaClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\MessagingTestCase;

class MetaClientTest extends MessagingTestCase
{
    private function send(): ProviderResult
    {
        return app(MetaClient::class)->send($this->connection->phone_id, 'v27.0', 'fictional-meta-token', '15550000002', 'shipment_update', 'pt_PT', ['REF-FICTICIA']);
    }

    public function test_fixed_url_bearer_and_template_payload(): void
    {
        $this->assertSame('accepted', $this->send()->state);
        Http::assertSent(fn ($r) => $r->url() === 'https://graph.facebook.com/v27.0/'.$this->connection->phone_id.'/messages' && $r->hasHeader('Authorization', 'Bearer fictional-meta-token') && $r['template']['components'][0]['parameters'][0]['text'] === 'REF-FICTICIA' && $r['messaging_product'] === 'whatsapp');
        Http::assertSentCount(1);
    }

    public function test_rejection_only_exposes_numeric_provider_code(): void
    {
        $this->fakeHttp(['*' => Http::response(['error' => ['code' => 190, 'message' => 'PRIVATE TOKEN MUST NOT ESCAPE']], 401)]);
        $result = $this->send();
        $this->assertSame('rejected', $result->state);
        $this->assertSame('190', $result->errorCode);
        $this->assertStringNotContainsString('PRIVATE', json_encode($result));
        Http::assertSentCount(1);
    }

    public function test_server_failure_and_missing_message_id_are_uncertain_without_retry(): void
    {
        foreach ([Http::response([], 500), Http::response([]), Http::response([], 302, ['Location' => 'https://evil.example.test'])] as $response) {
            $this->fakeHttp(['*' => $response]);
            $this->assertSame('unknown', $this->send()->state);
            Http::assertSentCount(1);
        }
    }

    public function test_timeout_is_uncertain_and_never_retried(): void
    {
        $calls = 0;
        $this->fakeHttp(['*' => function () use (&$calls) {
            $calls++;
            throw new ConnectionException('fictional sensitive failure');
        }]);
        $this->assertSame('unknown', $this->send()->state);
        $this->assertSame(1, $calls);
    }

    public function test_guard_blocks_even_if_general_http_is_enabled(): void
    {
        config(['platform.outbound_http_enabled' => true, 'messaging.mode' => 'live']);
        try {
            $this->send();
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }
        Http::assertNothingSent();
    }

    public function test_unmocked_meta_request_is_blocked(): void
    {
        $this->fakeHttp();
        $this->expectException(StrayRequestException::class);
        $this->send();
    }

    public function test_testing_environment_alone_cannot_enable_meta_on_persistent_database(): void
    {
        config(['database.connections.testing.database' => 'forbidden-persistent.sqlite']);
        try {
            $this->send();
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }
        Http::assertNothingSent();
    }

    public function test_local_environment_cannot_use_even_faked_meta_transport(): void
    {
        $this->app['env'] = 'local';
        try {
            $this->send();
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }
        Http::assertNothingSent();
    }
}
