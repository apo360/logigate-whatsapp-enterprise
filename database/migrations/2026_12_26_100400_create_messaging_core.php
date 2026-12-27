<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_applications', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('name');
            $t->string('external_id', 64)->unique();
            $t->text('app_secret');
            $t->text('verify_token');
            $t->timestamps();
        });
        Schema::create('channel_connections', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('channel_credential_id');
            $t->foreignId('provider_application_id')->constrained()->restrictOnDelete();
            $t->string('waba_id', 64);
            $t->string('phone_id', 64);
            $t->string('graph_version', 16);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'channel_account_id'])->references(['tenant_id', 'id'])->on('channel_accounts')->restrictOnDelete();
            $t->unique(['tenant_id', 'channel_account_id', 'channel_credential_id', 'provider_application_id', 'graph_version'], 'connection_identity');
        });
        // O vínculo composto inclui o canal: uma credencial de outro canal nunca pode ser usada.
        Schema::table('channel_credentials', function (Blueprint $t): void {
            $t->unique(['tenant_id', 'channel_account_id', 'id'], 'credential_tenant_channel_id');
        });
        Schema::table('channel_connections', function (Blueprint $t): void {
            $t->foreign(['tenant_id', 'channel_account_id', 'channel_credential_id'], 'connection_credential_fk')->references(['tenant_id', 'channel_account_id', 'id'])->on('channel_credentials')->restrictOnDelete();
        });
        Schema::create('message_templates', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('business_account_id');
            $t->string('name', 128);
            $t->string('language', 16);
            $t->unsignedInteger('revision')->default(0);
            $t->timestamps();
            $t->unique(['tenant_id', 'business_account_id', 'name', 'language'], 'template_identity');
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'business_account_id'])->references(['tenant_id', 'id'])->on('business_accounts')->restrictOnDelete();
        });
        Schema::create('template_versions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('message_template_id');
            $t->unsignedInteger('revision');
            $t->string('external_id', 64);
            $t->string('category', 32);
            $t->string('status', 32);
            $t->json('components');
            $t->char('definition_hash', 64);
            $t->timestamps();
            $t->unique(['tenant_id', 'message_template_id', 'revision'], 'template_revision');
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'message_template_id'])->references(['tenant_id', 'id'])->on('message_templates')->restrictOnDelete();
        });
        Schema::create('template_operations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_connection_id');
            $t->foreignId('business_account_id');
            $t->foreign(['tenant_id', 'business_account_id'])->references(['tenant_id', 'id'])->on('business_accounts')->restrictOnDelete();
            $t->string('name', 128);
            $t->string('language', 16);
            $t->char('fingerprint', 64);
            $t->string('state', 32);
            $t->string('error_code', 64)->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'business_account_id', 'name', 'language'], 'template_operation_identity');
            $t->foreign(['tenant_id', 'channel_connection_id'])->references(['tenant_id', 'id'])->on('channel_connections')->restrictOnDelete();
        });
        Schema::create('outbound_messages', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('message_template_id');
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->char('idempotency_hash', 64);
            $t->char('fingerprint', 64);
            $t->text('recipient');
            $t->text('parameters');
            $t->string('state', 32)->default('queued');
            $t->string('delivery_state', 32)->nullable();
            $t->unsignedInteger('attempt_number')->default(1);
            $t->timestamps();
            $t->unique(['tenant_id', 'submitted_by', 'idempotency_hash'], 'message_idempotency');
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'channel_account_id'])->references(['tenant_id', 'id'])->on('channel_accounts')->restrictOnDelete();
            $t->foreign(['tenant_id', 'message_template_id'])->references(['tenant_id', 'id'])->on('message_templates')->restrictOnDelete();
        });
        Schema::create('message_attempts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('outbound_message_id');
            $t->foreignId('channel_connection_id');
            $t->foreignId('template_version_id');
            $t->unsignedInteger('number');
            $t->string('state', 32)->default('queued');
            $t->string('provider_id', 512)->nullable();
            $t->char('provider_id_hash', 64)->nullable()->index();
            $t->string('error_code', 64)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'outbound_message_id', 'number'], 'message_attempt_number');
            $t->unique(['tenant_id', 'id']);
            foreach (['outbound_message_id' => 'outbound_messages', 'channel_connection_id' => 'channel_connections', 'template_version_id' => 'template_versions'] as $column => $table) {
                $t->foreign(['tenant_id', $column])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('message_outbox', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('message_attempt_id');
            $t->string('state', 32)->default('pending');
            $t->uuid('lease_token')->nullable();
            $t->timestamp('lease_until')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'message_attempt_id']);
            $t->foreign(['tenant_id', 'message_attempt_id'])->references(['tenant_id', 'id'])->on('message_attempts')->restrictOnDelete();
        });
        Schema::create('meta_inbox_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('provider_application_id')->constrained()->restrictOnDelete();
            $t->char('event_hash', 64);
            $t->char('provider_id_hash', 64)->index();
            $t->timestamp('next_attempt_at')->nullable();
            $t->json('event');
            $t->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('state', 32)->default('received');
            $t->string('reason', 64)->nullable();
            $t->timestamps();
            $t->unique(['provider_application_id', 'event_hash'], 'meta_event_identity');
        });
        Schema::create('message_receipts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('message_attempt_id');
            $t->foreignId('meta_inbox_event_id')->unique()->constrained()->restrictOnDelete();
            $t->string('status', 32);
            $t->unsignedBigInteger('provider_timestamp');
            $t->string('error_code', 64)->nullable();
            $t->timestamps();
            $t->foreign(['tenant_id', 'message_attempt_id'])->references(['tenant_id', 'id'])->on('message_attempts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['message_receipts', 'meta_inbox_events', 'message_outbox', 'message_attempts', 'outbound_messages', 'template_operations', 'template_versions', 'message_templates', 'channel_connections'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('channel_credentials', fn (Blueprint $t) => $t->dropUnique('credential_tenant_channel_id'));
        Schema::dropIfExists('provider_applications');
    }
};
