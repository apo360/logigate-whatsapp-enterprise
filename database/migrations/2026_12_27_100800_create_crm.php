<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_companies', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->text('name');
            $t->text('reference')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
        });
        Schema::table('contacts', function (Blueprint $t): void {
            $t->foreignId('crm_company_id')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreign(['tenant_id', 'crm_company_id'])->references(['tenant_id', 'id'])->on('crm_companies')->restrictOnDelete();
        });
        Schema::create('crm_leads', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('contact_id');
            $t->text('title');
            $t->string('state', 32)->default('open');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'contact_id'])->references(['tenant_id', 'id'])->on('contacts')->restrictOnDelete();
        });
        Schema::create('crm_pipelines', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
        });
        Schema::create('crm_stages', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('crm_pipeline_id');
            $t->string('name', 100);
            $t->unsignedInteger('position');
            $t->unsignedTinyInteger('probability');
            $t->timestamps();
            $t->unique(['tenant_id', 'crm_pipeline_id', 'position'], 'crm_stage_position');
            $t->unique(['tenant_id', 'crm_pipeline_id', 'id'], 'crm_pipeline_stage');
            $t->foreign(['tenant_id', 'crm_pipeline_id'])->references(['tenant_id', 'id'])->on('crm_pipelines')->restrictOnDelete();
        });
        Schema::create('crm_opportunities', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('contact_id');
            $t->foreignId('crm_lead_id')->nullable();
            $t->foreignId('crm_pipeline_id');
            $t->foreignId('crm_stage_id');
            $t->text('title');
            $t->unsignedBigInteger('amount_cents');
            $t->string('currency', 3);
            $t->string('state', 16)->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'crm_pipeline_id', 'crm_stage_id'])->references(['tenant_id', 'crm_pipeline_id', 'id'])->on('crm_stages')->restrictOnDelete();
            foreach (['contact_id' => 'contacts', 'crm_lead_id' => 'crm_leads'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('crm_activities', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('contact_id');
            $t->foreignId('assigned_user_id');
            $t->string('kind', 32);
            $t->text('subject');
            $t->text('body')->nullable();
            $t->timestamp('due_at');
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'contact_id'])->references(['tenant_id', 'id'])->on('contacts')->restrictOnDelete();
            $t->foreign(['tenant_id', 'assigned_user_id'])->references(['tenant_id', 'user_id'])->on('memberships')->restrictOnDelete();
        });
        Schema::create('contact_segments', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->json('criteria');
            $t->unique(['tenant_id', 'id']);
            $t->timestamps();
        });
        Schema::create('contact_consents', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('contact_id');
            $t->foreignId('channel_account_id');
            $t->string('purpose', 32);
            $t->unsignedInteger('version');
            $t->string('state', 16);
            $t->char('evidence_hash', 64);
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'contact_id', 'channel_account_id', 'purpose', 'version'], 'contact_consent_version');
            foreach (['contact_id' => 'contacts', 'channel_account_id' => 'channel_accounts'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('crm_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('contact_id');
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('kind', 64);
            $t->json('metadata');
            $t->timestamps();
            $t->foreign(['tenant_id', 'contact_id'])->references(['tenant_id', 'id'])->on('contacts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['crm_events', 'contact_consents', 'contact_segments', 'crm_activities', 'crm_opportunities', 'crm_stages', 'crm_pipelines', 'crm_leads'] as $t) {
            Schema::dropIfExists($t);
        }Schema::table('contacts', function (Blueprint $t): void {
            $t->dropForeign(['tenant_id', 'crm_company_id']);
            $t->dropForeign(['created_by']);
            $t->dropColumn(['crm_company_id', 'created_by']);
        });
        Schema::dropIfExists('crm_companies');
    }
};
