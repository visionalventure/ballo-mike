<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_tiers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // Higher shows higher.
            $table->unsignedSmallInteger('rank');
            $table->unsignedSmallInteger('max_active')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestampsTz();
            $table->unique(['country_id', 'name']);
            $table->unique(['id', 'country_id']);
        });

        Schema::create('tier_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('profile_id');
            $table->uuid('tier_id');
            $table->uuid('country_id');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->foreignUuid('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500);
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignUuid('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['profile_id', 'ends_at']);
            $table->index(['tier_id', 'ends_at']);
            // A tier only ever applies to a listing in its own country.
            $table->foreign(['profile_id', 'country_id'])->references(['id', 'country_id'])->on('profiles')->cascadeOnDelete();
            $table->foreign(['tier_id', 'country_id'])->references(['id', 'country_id'])->on('listing_tiers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tier_assignments');
        Schema::dropIfExists('listing_tiers');
    }
};
