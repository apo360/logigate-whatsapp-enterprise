<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('issuer', 120);
            $table->string('event_id', 100);
            $table->string('event', 80);
            $table->string('body_hash', 64);
            $table->string('outcome', 16);
            $table->timestamp('processed_at');
            $table->unique(['issuer', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_webhook_events');
    }
};
