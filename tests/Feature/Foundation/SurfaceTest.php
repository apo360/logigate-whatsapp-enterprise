<?php

namespace Tests\Feature\Foundation;

use App\Livewire\System\FoundationStatus;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class SurfaceTest extends TestCase
{
    public function test_public_foundation_endpoints_work_without_database_queries(): void
    {
        Event::listen(QueryExecuted::class, fn () => $this->fail('A fundação não deve consultar a base para responder.'));

        $this->get('/')->assertOk()->assertSee('Logigate WhatsApp Enterprise')->assertSee('Identidade, empresas e canais');
        $this->get('/up')->assertOk();
        $this->getJson('/api/v1/status')->assertOk()->assertExactJson([
            'status' => 'ok',
            'name' => 'Logigate WhatsApp Enterprise',
            'version' => '0.4.0',
            'stage' => 'erp_integration_simulation',
        ]);

        $this->assertSame([], DB::getConnections());
    }

    public function test_livewire_component_uses_the_independent_system_module(): void
    {
        Livewire::test(FoundationStatus::class)
            ->assertSee('Logigate WhatsApp Enterprise')
            ->assertSee('Identidade, empresas e canais');
    }

    public function test_no_business_or_meta_endpoints_are_exposed_in_this_lot(): void
    {
        foreach (['/api/v1/messages', '/api/webhooks/whatsapp', '/portal-cliente/Validar-Codigo'] as $path) {
            $this->getJson($path)->assertNotFound();
            $this->postJson($path)->assertNotFound();
        }
    }
}
