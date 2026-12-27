<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t): void {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->string('timezone', 64)->default('Africa/Luanda');
            $t->json('schedule');
            $t->unsignedInteger('first_response_seconds')->default(900);
            $t->unsignedInteger('resolution_seconds')->default(86400);
            $t->foreignId('escalation_department_id')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->foreign(['tenant_id', 'escalation_department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
        });
        Schema::create('department_members', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('department_id');
            $t->foreignId('user_id');
            $t->boolean('is_active')->default(true);
            $t->boolean('available')->default(false);
            $t->unsignedInteger('capacity')->default(5);
            $t->timestamps();
            $t->unique(['tenant_id', 'department_id', 'user_id']);
            $t->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
            $t->foreign(['tenant_id', 'user_id'])->references(['tenant_id', 'user_id'])->on('memberships')->restrictOnDelete();
        });
        Schema::table('conversations', function (Blueprint $t): void {
            $t->foreignId('department_id')->nullable();
            $t->foreignId('assigned_user_id')->nullable();
            $t->unsignedTinyInteger('priority')->default(0);
            $t->timestamp('waiting_since')->nullable();
            $t->timestamp('response_due_at')->nullable();
            $t->timestamp('resolution_due_at')->nullable();
            $t->timestamp('escalated_at')->nullable();
            $t->unsignedInteger('response_seconds')->nullable();
            $t->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
            $t->foreign(['tenant_id', 'assigned_user_id'])->references(['tenant_id', 'user_id'])->on('memberships')->restrictOnDelete();
        });
        Schema::create('assignment_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('conversation_id');
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('kind', 32);
            $t->foreignId('from_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('to_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('department_id')->nullable();
            $t->timestamps();
            $t->foreign(['tenant_id', 'conversation_id'])->references(['tenant_id', 'id'])->on('conversations')->restrictOnDelete();
            $t->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_events');
        Schema::table('conversations', function (Blueprint $t): void {
            $t->dropForeign(['tenant_id', 'department_id']);
            $t->dropForeign(['tenant_id', 'assigned_user_id']);
            $t->dropColumn(['department_id', 'assigned_user_id', 'priority', 'waiting_since', 'response_due_at', 'resolution_due_at', 'escalated_at', 'response_seconds']);
        });
        Schema::dropIfExists('department_members');
        Schema::dropIfExists('departments');
    }
};
