<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['permissions', 'roles'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestampsTz();
                $table->unique(['name', 'guard_name']);
            });
        }

        foreach (['permission', 'role'] as $kind) {
            Schema::create("model_has_{$kind}s", function (Blueprint $table) use ($kind) {
                $table->foreignId("{$kind}_id")->constrained("{$kind}s")->cascadeOnDelete();
                $table->string('model_type');
                $table->uuid('model_uuid');
                $table->index(['model_uuid', 'model_type']);
                $table->primary(["{$kind}_id", 'model_uuid', 'model_type']);
            });
        }

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        foreach (['role_has_permissions', 'model_has_roles', 'model_has_permissions', 'roles', 'permissions'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
