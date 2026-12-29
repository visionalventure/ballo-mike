<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who is responsible for safety. Often people with no account, so not tied to users.
        Schema::create('safety_contacts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('role')->unique();
            $table->text('name');
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->timestampsTz();
        });

        Schema::create('country_safety', function (Blueprint $table) {
            $table->foreignUuid('country_id')->primary()->constrained()->cascadeOnDelete();
            foreach (['emergency_number', 'police_unit', 'child_hotline', 'trafficking_line', 'legal_duty', 'evidence_retention'] as $column) {
                $table->string($column, 500)->nullable();
            }
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_safety');
        Schema::dropIfExists('safety_contacts');
    }
};
