<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_consents', fn (Blueprint $t) => $t->char('phone_hash', 64));
        Schema::create('campaigns', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('channel_account_id');
            $t->foreignId('contact_segment_id');
            $t->foreignId('template_version_id');
            $t->text('parameters');
            $t->json('excluded_contacts');
            $t->string('state', 32)->default('draft');
            $t->unsignedInteger('revision')->default(1);
            $t->unsignedBigInteger('budget_cents');
            $t->unsignedInteger('unit_cost_cents');
            $t->unsignedBigInteger('reserved_cents')->default(0);
            $t->string('currency', 3);
            $t->timestamp('scheduled_at');
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            foreach (['channel_account_id' => 'channel_accounts', 'template_version_id' => 'template_versions'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }$t->foreign(['tenant_id', 'contact_segment_id'])->references(['tenant_id', 'id'])->on('contact_segments')->restrictOnDelete();
        });
        Schema::create('campaign_approvals', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('campaign_id');
            $t->unsignedInteger('revision');
            $t->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $t->char('definition_hash', 64);
            $t->unsignedInteger('audience_count');
            $t->timestamps();
            $t->unique(['campaign_id', 'revision']);
            $t->foreign(['tenant_id', 'campaign_id'])->references(['tenant_id', 'id'])->on('campaigns')->restrictOnDelete();
        });
        Schema::create('campaign_recipients', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('campaign_id');
            $t->foreignId('contact_id');
            $t->foreignId('contact_consent_id');
            $t->char('phone_hash', 64);
            $t->text('parameters');
            $t->foreignId('outbound_message_id')->nullable()->unique();
            $t->string('state', 32)->default('eligible');
            $t->string('reason', 64)->nullable();
            $t->timestamp('reserved_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['campaign_id', 'contact_id']);
            foreach (['campaign_id' => 'campaigns', 'contact_id' => 'contacts', 'contact_consent_id' => 'contact_consents', 'outbound_message_id' => 'outbound_messages'] as $c => $table) {
                $t->foreign(['tenant_id', $c])->references(['tenant_id', 'id'])->on($table)->restrictOnDelete();
            }
        });
        Schema::create('campaign_costs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('campaign_recipient_id')->unique();
            $t->unsignedInteger('amount_cents');
            $t->string('state', 16);
            $t->timestamps();
            $t->foreign(['tenant_id', 'campaign_recipient_id'])->references(['tenant_id', 'id'])->on('campaign_recipients')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['campaign_costs', 'campaign_recipients', 'campaign_approvals', 'campaigns'] as $t) {
            Schema::dropIfExists($t);
        }Schema::table('contact_consents', fn (Blueprint $t) => $t->dropColumn('phone_hash'));
    }
};
