<?php

use App\Application\Automation\RunFlows;
use App\Application\Automation\Webhooks;
use App\Application\Campaigns\Campaigns;
use App\Application\Erp\PublishStatusEvents;
use App\Application\Inbox\DispatchReply;
use App\Application\Inbox\InboundMessages;
use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\ProcessInbox;
use App\Application\Messaging\PublishOutbox;
use App\Models\Campaign;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Artisan;

Artisan::command('wae:outbox {--limit=100}', function (): void {
    $this->info('Publicados: '.app(PublishOutbox::class)->publish((int) $this->option('limit')));
})->purpose('Publicar a outbox apenas em testes isolados simulados');
Artisan::command('wae:inbox {--limit=100}', function (): void {
    $this->info('Processados: '.app(ProcessInbox::class)->pending((int) $this->option('limit')));
})->purpose('Reconciliar recibos simulados, incluindo os que chegaram antes da resposta');
Artisan::command('wae:recover-attempts', function (): void {
    $this->info('Suspensas: '.app(DispatchMessage::class)->recoverStalled());
})->purpose('Marcar tentativas interrompidas como incertas, sem reenvio');

Artisan::command('wae:erp-callbacks {--limit=100}', function (): void {
    $this->info('Published: '.app(PublishStatusEvents::class)->publish((int) $this->option('limit')));
})->purpose('Process ERP status outbox only in isolated simulated tests');

Artisan::command('wae:inbound {--limit=100}', function (): void {
    $this->info('Processed: '.app(InboundMessages::class)->pending((int) $this->option('limit')));
});
Artisan::command('wae:replies', function (): void {
    $this->info('Published: '.app(DispatchReply::class)->publish());
});
Artisan::command('wae:recover-replies', function (): void {
    $this->info('Uncertain: '.app(DispatchReply::class)->recover());
});
Artisan::command('wae:automation-tick', function (): void {
    $this->info('Steps: '.app(RunFlows::class)->tick());
});
Artisan::command('wae:automation-webhooks', function (): void {
    $this->info('Published: '.app(Webhooks::class)->publish());
});
Artisan::command('wae:campaigns-tick', function (): void {
    SimulationOnly::ensure();
    $n = 0;
    foreach (Campaign::withoutGlobalScopes()->whereIn('state', ['approved', 'running'])->where('scheduled_at', '<=', now())->get() as $c) {
        $n += app(TenantContext::class)->run($c->tenant_id, fn () => app(Campaigns::class)->prepare(User::findOrFail($c->created_by), $c->public_id));
    }$this->info('Prepared: '.$n);
});
