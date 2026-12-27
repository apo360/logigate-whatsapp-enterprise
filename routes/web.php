<?php

use App\Http\Controllers\Auth\CentralLoginController;
use App\Http\Controllers\Auth\CentralWebhookController;
use App\Http\Controllers\Auth\SecondFactorController;
use App\Http\Controllers\Channels\ChannelController;
use App\Http\Controllers\Messaging\MetaWebhookController;
use App\Http\Controllers\Messaging\WorkspaceMessagingController;
use App\Http\Controllers\Operations\WorkspaceController;
use App\Http\Controllers\Organization\MemberController;
use App\Http\Controllers\Organization\TenantController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'foundation')->name('home');
Route::post('/auth/central/webhook', CentralWebhookController::class)->middleware('throttle:60,1')->name('central.webhook');
Route::view('/login', 'auth.login')->name('login');
Route::get('/auth/central/redirect', [CentralLoginController::class, 'redirect'])->middleware(['guest', 'throttle:central-login'])->name('central.redirect');
Route::get('/auth/central/callback', [CentralLoginController::class, 'callback'])->middleware(['guest', 'throttle:central-login'])->block(30, 10)->name('central.callback');
Route::post('/logout', [CentralLoginController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'central.session'])->group(function (): void {
    Route::get('/security/second-factor', [SecondFactorController::class, 'show'])->name('mfa.show');
    Route::post('/security/second-factor', [SecondFactorController::class, 'verify'])->middleware('throttle:second-factor')->name('mfa.verify');
    Route::middleware('mfa')->group(function (): void {
        Route::get('/organizations', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('/organizations/{tenant}/select', [TenantController::class, 'select'])->name('tenants.select');
        Route::prefix('workspace')->middleware('tenant')->group(function (): void {
            Route::get('/inbox', [WorkspaceController::class, 'inbox'])->name('ops.inbox');
            Route::get('/support', [WorkspaceController::class, 'support'])->name('ops.support');
            Route::get('/crm', [WorkspaceController::class, 'crm'])->name('ops.crm');
            Route::get('/campaigns/{campaign}', [WorkspaceController::class, 'campaignReview'])->name('ops.campaign-review');
            Route::get('/campaigns', [WorkspaceController::class, 'campaigns'])->name('ops.campaigns');
            Route::get('/automations', [WorkspaceController::class, 'automations'])->name('ops.automations');
            Route::get('/attachments/{attachment}', [WorkspaceController::class, 'attachment'])->name('ops.attachment');
            Route::post('/departments', [WorkspaceController::class, 'department']);
            Route::post('/operators', [WorkspaceController::class, 'operator']);
            Route::post('/operators/{member}/availability', [WorkspaceController::class, 'availability']);
            Route::post('/conversations/{conversation}/transition', [WorkspaceController::class, 'move']);
            Route::post('/departments/{department}/distribute', [WorkspaceController::class, 'distribute']);
            Route::post('/support/escalate', [WorkspaceController::class, 'escalate']);
            Route::post('/crm/contacts', [WorkspaceController::class, 'contact']);
            Route::post('/crm/leads', [WorkspaceController::class, 'lead']);
            Route::post('/crm/leads/{lead}/state', [WorkspaceController::class, 'leadState']);
            Route::post('/crm/companies', [WorkspaceController::class, 'company']);
            Route::post('/crm/link-company', [WorkspaceController::class, 'linkCompany']);
            Route::post('/crm/pipelines', [WorkspaceController::class, 'pipeline']);
            Route::post('/crm/opportunities', [WorkspaceController::class, 'opportunity']);
            Route::post('/crm/opportunities/{opportunity}/stage', [WorkspaceController::class, 'stage']);
            Route::post('/crm/activities', [WorkspaceController::class, 'activity']);
            Route::post('/crm/activities/{activity}/complete', [WorkspaceController::class, 'complete']);
            Route::post('/consents', [WorkspaceController::class, 'consent']);
            Route::post('/segments', [WorkspaceController::class, 'segment']);
            Route::post('/campaigns', [WorkspaceController::class, 'campaign']);
            Route::post('/campaigns/{campaign}/approve', [WorkspaceController::class, 'approve']);
            Route::post('/campaigns/{campaign}/state', [WorkspaceController::class, 'campaignState']);
            Route::post('/automations', [WorkspaceController::class, 'flow']);
            Route::post('/automations/{flow}/state', [WorkspaceController::class, 'flowState']);
            Route::post('/automations/{flow}/start', [WorkspaceController::class, 'startFlow']);
            Route::post('/quick-replies', [WorkspaceController::class, 'quickReply']);
            Route::view('/templates', 'operations.templates')->middleware('can:templates.view')->name('templates.index');
            Route::get('/communication', [WorkspaceMessagingController::class, 'index'])->name('communication.index');
            Route::post('/messages', [WorkspaceMessagingController::class, 'submit']);
            Route::post('/messages/{message}/retry', [WorkspaceMessagingController::class, 'retry']);
            Route::post('/channels/{channel}/templates/sync', [WorkspaceMessagingController::class, 'sync']);
            Route::post('/channels/{channel}/templates', [WorkspaceMessagingController::class, 'create']);
            Route::get('/channels', [ChannelController::class, 'index'])->name('channels.index');
            Route::post('/accounts', [ChannelController::class, 'account'])->name('accounts.store');
            Route::post('/channels', [ChannelController::class, 'channel'])->name('channels.store');
            Route::post('/channels/{channel}/credentials', [ChannelController::class, 'credentials'])->name('channels.credentials');
            Route::post('/channels/{channel}/disable', [ChannelController::class, 'disable'])->name('channels.disable');
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::post('/members', [MemberController::class, 'assign'])->name('members.assign');
            Route::post('/members/{membership}/revoke', [MemberController::class, 'revoke'])->whereNumber('membership')->name('members.revoke');
        });
    });
});

Route::get('/webhooks/meta/{application}', [MetaWebhookController::class, 'verify'])->middleware('throttle:60,1');
Route::post('/webhooks/meta/{application}', [MetaWebhookController::class, 'receive'])->middleware('throttle:120,1');
