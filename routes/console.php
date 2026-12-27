<?php

use App\Application\Erp\PublishStatusEvents;
use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\ProcessInbox;
use App\Application\Messaging\PublishOutbox;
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
