<?php

namespace Tests\Security;

use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OutboundHttpIsolationTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function externalDestinations(): array
    {
        return [
            'meta-ficticia' => ['https://meta.example.test/v27.0/fictional/messages'],
            'central-ficticia' => ['https://central.example.test/api/v1/organizations'],
            'outro-fornecedor' => ['https://provider.example.test/messages'],
        ];
    }

    #[DataProvider('externalDestinations')]
    public function test_unmocked_http_is_rejected_before_transport(string $url): void
    {
        $this->assertFalse(config('platform.outbound_http_enabled'));
        $this->expectException(StrayRequestException::class);

        Http::post($url, ['reference' => 'fictional']);
    }

    public function test_explicit_http_fakes_remain_available_for_contract_tests(): void
    {
        Http::fake(['https://provider.example.test/*' => Http::response(['accepted' => true], 202)]);

        $response = Http::post('https://provider.example.test/messages', ['reference' => 'fictional']);

        $this->assertSame(202, $response->status());
        Http::assertSentCount(1);
    }

    public function test_email_queue_and_broadcasting_have_no_external_transport(): void
    {
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('null', config('queue.default'));
        $this->assertSame('null', config('broadcasting.default'));
    }
}
