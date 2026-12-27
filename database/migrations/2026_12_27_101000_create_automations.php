<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_flows', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('trigger', 32);
            $t->unsignedInteger('revision')->default(1);
            $t->string('state', 16)->default('draft');
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
        });
        Schema::create('automation_versions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('automation_flow_id');
            $t->unsignedInteger('revision');
            $t->text('definition');
            $t->timestamps();
            $t->unique(['automation_flow_id', 'revision']);
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'automation_flow_id'])->references(['tenant_id', 'id'])->on('automation_flows')->restrictOnDelete();
        });
        Schema::create('automation_runs', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('automation_version_id');
            $t->foreignId('contact_id');
            $t->foreignId('conversation_id')->nullable();
            $t->char('event_hash', 64);
            $t->string('state', 16)->default('pending');
            $t->unsignedInteger('cursor')->default(0);
            $t->unsignedTinyInteger('depth')->default(0);
            $t->timestamp('run_at');
            $t->string('error_code', 64)->nullable();
            $t->timestamps();
            $t->unique(['automation_version_id', 'event_hash']);
            $t->unique(['tenant_id', 'id']);
            foreach (['automation_version_id' => 'automation_versions', 'contact_id' => 'contacts', 'conversation_id' => 'conversations'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('automation_steps', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('automation_run_id');
            $t->unsignedInteger('position');
            $t->string('kind', 32);
            $t->foreignId('outbound_message_id')->nullable()->unique();
            $t->foreignId('conversation_reply_id')->nullable()->unique();
            $t->foreignId('contact_consent_id')->nullable();
            $t->timestamps();
            $t->unique(['automation_run_id', 'position']);
            $t->unique(['tenant_id', 'id']);
            foreach (['automation_run_id' => 'automation_runs', 'outbound_message_id' => 'outbound_messages', 'conversation_reply_id' => 'conversation_replies', 'contact_consent_id' => 'contact_consents'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('automation_connectors', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->string('base_url');
            $t->text('secret');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
        });
        Schema::create('automation_webhooks', function (Blueprint $t): void {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('automation_connector_id');
            $t->foreignId('automation_step_id')->unique();
            $t->json('payload');
            $t->string('state', 16)->default('pending');
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('next_attempt_at')->nullable();
            $t->uuid('lease_token')->nullable();
            $t->timestamp('lease_until')->nullable();
            $t->timestamps();
            foreach (['automation_connector_id' => 'automation_connectors', 'automation_step_id' => 'automation_steps'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        foreach (['automation_webhooks', 'automation_connectors', 'automation_steps', 'automation_runs', 'automation_versions', 'automation_flows'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
