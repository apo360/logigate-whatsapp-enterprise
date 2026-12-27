<?php

use App\Application\Erp\PauseIntegration;
use App\Application\Erp\PublishStatusEvents;
use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\ProcessInbox;
use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use App\Support\TenantContext;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\ErpTestCase;

chdir(dirname(__DIR__, 2));
require 'tests/bootstrap.php';
function wire(array $data): void
{
    fwrite(STDOUT, json_encode($data, JSON_THROW_ON_ERROR)."\n");
    fflush(STDOUT);
}
function fakeWire(): void
{
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(function ($r) {
        wire(['kind' => 'http', 'url' => $r->url(), 'method' => $r->method(), 'headers' => $r->headers(), 'body' => $r->body()]);
        $response = json_decode(fgets(STDIN), true, 32, JSON_THROW_ON_ERROR);

        return Http::response($response['body'], $response['status'], $response['headers'] ?? []);
    });
}
class EnterpriseWireFixture extends ErpTestCase
{
    public function fixture(): void {}

    public function boot(): array
    {
        parent::setUp();

        return ['integration_id' => $this->integration->public_id, 'api_token' => $this->apiToken, 'shared_secret' => $this->sharedSecret];
    }

    public function request(array $c): array
    {
        $server = [];
        foreach ($c['headers'] ?? [] as $k => $v) {
            $key = strtoupper(str_replace('-', '_', $k));
            $server[$key === 'CONTENT_TYPE' ? $key : 'HTTP_'.$key] = is_array($v) ? implode(',', $v) : $v;
        }$r = $this->call($c['method'], $c['url'], [], [], [], $server, $c['body'] ?? '');

        return ['status' => $r->getStatusCode(), 'body' => json_decode($r->getContent(), true), 'headers' => []];
    }

    public function dispatch(): array
    {
        foreach (MessageAttempt::withoutGlobalScopes()->get(['id', 'tenant_id']) as $a) {
            app(DispatchMessage::class)->handle($a->tenant_id, $a->id);
        }

        return ['done' => true];
    }

    public function deliverReceipt(array $c): array
    {
        $this->webhook($this->receipt($c['status'] ?? 'delivered', $c['wamid'] ?? 'wamid.WireFixture001'))->assertOk();
        app(ProcessInbox::class)->pending();

        return ['done' => true];
    }

    public function pause(): array
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => app(PauseIntegration::class)->handle($this->integration, $this->actor, 'WIRE-ROLLBACK'));

        return ['done' => true];
    }

    public function state(array $c): array
    {
        $m = OutboundMessage::withoutGlobalScopes()->first();
        $raw = '';
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'") as $t) {
            $raw .= DB::table($t->name)->get()->toJson();
        }

        return ['state' => $m?->state, 'delivery_state' => $m?->delivery_state, 'version' => $m?->state_version, 'messages' => OutboundMessage::withoutGlobalScopes()->count(), 'otp_in_database' => isset($c['code']) && str_contains($raw, $c['code'])];
    }
}
ob_start();
try {
    $fixture = new EnterpriseWireFixture('fixture');
    $ready = $fixture->boot();
} catch (Throwable $e) {
    ob_end_clean();
    wire(['kind' => 'error', 'class' => get_class($e), 'file' => basename($e->getFile()), 'line' => $e->getLine()]);
    exit(1);
}ob_end_clean();
fakeWire();
wire(['kind' => 'ready', ...$ready]);
while ($line = fgets(STDIN)) {
    $c = json_decode($line, true);
    if (($c['op'] ?? null) === 'stop') {
        wire(['kind' => 'result', 'stopped' => true]);
        break;
    }ob_start();
    try {
        $result = match ($c['op']) {
            'http' => $fixture->request($c),'dispatch' => $fixture->dispatch(),'receipt' => $fixture->deliverReceipt($c),'pause' => $fixture->pause(),'state' => $fixture->state($c),'callbacks' => ['published' => app(PublishStatusEvents::class)->publish()],default => throw new RuntimeException('Unknown command')
        };
        ob_end_clean();
        wire(['kind' => 'result', 'data' => $result]);
    } catch (Throwable $e) {
        ob_end_clean();
        wire(['kind' => 'error', 'class' => get_class($e), 'file' => basename($e->getFile()), 'line' => $e->getLine()]);
    }
}
