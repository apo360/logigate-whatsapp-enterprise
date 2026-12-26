<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('guard_name', 32);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('guard_name', 32);
            $table->timestamps();
            $table->unique(['tenant_id', 'name', 'guard_name']);
            $table->unique(['tenant_id', 'id']);
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type', 128);
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('tenant_id');
            $table->primary(['tenant_id', 'role_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type']);
            $table->foreign(['tenant_id', 'role_id'])->references(['tenant_id', 'id'])->on('roles')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'model_id'])->references(['tenant_id', 'user_id'])->on('memberships')->cascadeOnDelete();
        });
        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->string('model_type', 128);
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('tenant_id');
            $table->primary(['tenant_id', 'permission_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type']);
            $table->foreign(['tenant_id', 'model_id'])->references(['tenant_id', 'user_id'])->on('memberships')->cascadeOnDelete();
        });
        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        foreach (['role_has_permissions', 'model_has_permissions', 'model_has_roles', 'roles', 'permissions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
