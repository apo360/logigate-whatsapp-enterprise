<?php

namespace Tests\Feature\Foundation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\OperationsTestCase;

class EnterpriseIndependenceTest extends OperationsTestCase
{
    public function test_four_modules_work_without_an_erp_binding_or_erp_requests(): void
    {
        $this->assertFalse(config('erp.enabled'));
        foreach (['erp_integrations', 'erp_credentials', 'erp_submissions'] as $table) {
            $this->assertSame(0, DB::table($table)->count());
        }
        $this->signIn($this->actor, $this->tenant);
        foreach (['/workspace/channels', '/workspace/inbox', '/workspace/crm', '/workspace/templates'] as $path) {
            $this->get($path)->assertOk();
        }
        // The central identity provider is a separate service; it is faked here.
        Http::assertNotSent(fn ($request) => ! str_starts_with($request->url(), 'https://central.example.test/'));
        foreach (['erp_integrations', 'erp_credentials', 'erp_submissions'] as $table) {
            $this->assertSame(0, DB::table($table)->count());
        }
    }

    public function test_optional_erp_api_rejects_submissions_by_default(): void
    {
        $this->postJson('/api/erp/v1/notifications', [])->assertStatus(503)->assertJsonPath('code', 'erp_disabled');
        $this->assertSame(0, DB::table('erp_submissions')->count());
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/api/enterprise/'));
    }
}
