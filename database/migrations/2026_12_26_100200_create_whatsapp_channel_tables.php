<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('external_id', 64)->unique();
            $table->string('environment', 16);
            $table->timestamps();
            $table->unique(['tenant_id', 'id']);
        });
        Schema::create('channel_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('business_account_id');
            $table->string('name');
            $table->string('external_phone_id', 64)->unique();
            $table->string('phone_e164', 20)->nullable();
            $table->string('state', 20)->default('configured');
            $table->timestamps();
            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'business_account_id'])->references(['tenant_id', 'id'])->on('business_accounts')->restrictOnDelete();
        });
        Schema::create('channel_credentials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('channel_account_id');
            $table->unsignedInteger('version');
            $table->text('access_token');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'channel_account_id', 'version']);
            $table->foreign(['tenant_id', 'channel_account_id'])->references(['tenant_id', 'id'])->on('channel_accounts')->restrictOnDelete();
        });
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->json('metadata');
            $table->timestamp('created_at');
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_events', 'channel_credentials', 'channel_accounts', 'business_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
