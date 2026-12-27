<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_grants', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('user_id');
            $t->timestamps();
            $t->unique(['tenant_id', 'channel_account_id', 'user_id']);
            $t->foreign(['tenant_id', 'channel_account_id'])->references(['tenant_id', 'id'])->on('channel_accounts')->restrictOnDelete();
            $t->foreign(['tenant_id', 'user_id'])->references(['tenant_id', 'user_id'])->on('memberships')->restrictOnDelete();
        });
        Schema::create('contacts', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->text('name');
            $t->text('phone');
            $t->char('phone_hash', 64);
            $t->json('tags');
            $t->text('custom_fields')->nullable();
            $t->boolean('suppressed')->default(false);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'phone_hash']);
        });
        Schema::create('conversations', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('contact_id');
            $t->string('state', 32)->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('last_inbound_at')->nullable();
            $t->timestamp('first_response_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'channel_account_id', 'contact_id'], 'conversation_identity');
            foreach (['channel_account_id' => 'channel_accounts', 'contact_id' => 'contacts'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('inbound_deliveries', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('provider_application_id')->constrained()->restrictOnDelete();
            $t->char('provider_id_hash', 64);
            $t->char('fingerprint', 64);
            $t->text('payload')->nullable();
            $t->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('state', 32);
            $t->string('reason', 64)->nullable();
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamps();
            $t->unique(['provider_application_id', 'provider_id_hash']);
        });
        Schema::create('conversation_messages', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_id');
            $t->foreignId('inbound_delivery_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('direction', 16);
            $t->string('kind', 32);
            $t->text('body')->nullable();
            $t->text('provider_id')->nullable();
            $t->timestamp('occurred_at');
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'conversation_id'])->references(['tenant_id', 'id'])->on('conversations')->restrictOnDelete();
        });
        Schema::create('message_attachments', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_message_id');
            $t->foreignId('channel_connection_id');
            $t->string('media_id', 64);
            $t->string('mime', 128);
            $t->text('filename')->nullable();
            $t->char('expected_hash', 64)->nullable();
            $t->longText('content')->nullable();
            $t->string('state', 32)->default('pending');
            $t->unsignedInteger('bytes')->default(0);
            $t->timestamps();
            foreach (['conversation_message_id' => 'conversation_messages', 'channel_connection_id' => 'channel_connections'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('conversation_replies', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_id');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('channel_connection_id');
            $t->char('idempotency_hash', 64);
            $t->char('fingerprint', 64);
            $t->text('body');
            $t->string('state', 32)->default('queued');
            $t->text('provider_id')->nullable();
            $t->char('provider_id_hash', 64)->nullable()->index();
            $t->string('delivery_state', 16)->nullable();
            $t->string('error_code', 64)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'actor_id', 'idempotency_hash'], 'reply_idempotency');
            foreach (['conversation_id' => 'conversations', 'channel_connection_id' => 'channel_connections'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('reply_outboxes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_reply_id')->unique();
            $t->string('state', 32)->default('pending');
            $t->uuid('lease_token')->nullable();
            $t->timestamp('lease_until')->nullable();
            $t->timestamps();
            $t->foreign(['tenant_id', 'conversation_reply_id'])->references(['tenant_id', 'id'])->on('conversation_replies')->restrictOnDelete();
        });
        Schema::create('quick_replies', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('reply_receipts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_reply_id');
            $t->foreignId('meta_inbox_event_id')->unique()->constrained()->restrictOnDelete();
            $t->string('status', 16);
            $t->unsignedBigInteger('provider_timestamp');
            $t->timestamp('created_at');
            $t->foreign(['tenant_id', 'conversation_reply_id'])->references(['tenant_id', 'id'])->on('conversation_replies')->restrictOnDelete();
        });
        Schema::create('workspace_changes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('conversation_id');
            $t->string('kind', 32);
            $t->timestamps();
            foreach (['channel_account_id' => 'channel_accounts', 'conversation_id' => 'conversations'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        foreach (['reply_receipts', 'workspace_changes', 'quick_replies', 'reply_outboxes', 'conversation_replies', 'message_attachments', 'conversation_messages', 'inbound_deliveries', 'conversations', 'contacts', 'channel_grants'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
