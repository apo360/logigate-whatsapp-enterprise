<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_integrations', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('origin', 128);
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('authentication_template_id')->nullable();
            $t->foreignId('utility_template_id')->nullable();
            $t->string('base_url');
            $t->unsignedInteger('epoch')->default(1);
            $t->boolean('accepting')->default(false);
            $t->boolean('dispatch_paused')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'origin']);
            $t->foreign(['tenant_id', 'channel_account_id'])->references(['tenant_id', 'id'])->on('channel_accounts')->restrictOnDelete();
            foreach (['authentication_template_id', 'utility_template_id'] as $c) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on('message_templates')->restrictOnDelete();
            }
        });
        Schema::create('erp_credentials', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('erp_integration_id');
            $t->unsignedInteger('version');
            $t->char('token_hash', 64)->unique();
            $t->text('shared_secret');
            $t->json('scopes');
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['erp_integration_id', 'version']);
            $t->foreign(['tenant_id', 'erp_integration_id'])->references(['tenant_id', 'id'])->on('erp_integrations')->restrictOnDelete();
        });
        Schema::create('erp_submissions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('erp_integration_id');
            $t->foreignId('erp_credential_id');
            $t->foreignId('outbound_message_id')->unique();
            $t->uuid('notification_id');
            $t->unsignedInteger('attempt');
            $t->unsignedInteger('epoch');
            $t->string('purpose', 32);
            $t->uuid('material_reference');
            $t->timestamp('expires_at');
            $t->char('idempotency_hash', 64);
            $t->char('fingerprint', 64);
            $t->timestamps();
            $t->unique(['erp_integration_id', 'notification_id', 'attempt'], 'erp_business_identity');
            $t->unique(['erp_integration_id', 'idempotency_hash'], 'erp_idempotency');
            $t->unique(['tenant_id', 'id']);
            foreach (['erp_integration_id' => 'erp_integrations', 'erp_credential_id' => 'erp_credentials', 'outbound_message_id' => 'outbound_messages'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::table('outbound_messages', fn (Blueprint $t) => $t->unsignedInteger('state_version')->default(1));
        Schema::create('erp_status_events', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('erp_submission_id');
            $t->unsignedInteger('state_version');
            $t->json('payload');
            $t->string('state', 32)->default('pending');
            $t->unsignedInteger('deliveries')->default(0);
            $t->uuid('lease_token')->nullable();
            $t->timestamp('lease_until')->nullable();
            $t->timestamp('next_attempt_at')->nullable();
            $t->string('error_code', 64)->nullable();
            $t->timestamps();
            $t->unique(['erp_submission_id', 'state_version']);
            $t->foreign(['tenant_id', 'erp_submission_id'])->references(['tenant_id', 'id'])->on('erp_submissions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_status_events');
        Schema::table('outbound_messages', fn (Blueprint $t) => $t->dropColumn('state_version'));
        foreach (['erp_submissions', 'erp_credentials', 'erp_integrations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
