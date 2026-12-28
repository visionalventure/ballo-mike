<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestampsTz();
            $table->unique(['country_id', 'slug']);
            $table->unique(['id', 'country_id']);
        });

        Schema::create('counties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('region_id');
            $table->uuid('country_id');
            $table->string('name');
            $table->timestampsTz();
            $table->unique(['region_id', 'name']);
            $table->unique(['id', 'country_id']);
            $table->foreign(['region_id', 'country_id'])->references(['id', 'country_id'])->on('regions')->cascadeOnDelete();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('country_id');
            $table->uuid('region_id');
            $table->uuid('county_id')->nullable();
            $table->string('name');
            $table->string('slug');
            $table->timestampsTz();
            $table->unique(['country_id', 'slug']);
            $table->unique(['id', 'country_id']);
            $table->foreign(['region_id', 'country_id'])->references(['id', 'country_id'])->on('regions')->cascadeOnDelete();
            $table->foreign(['county_id', 'country_id'])->references(['id', 'country_id'])->on('counties');
        });

        Schema::table('service_categories', fn (Blueprint $table) => $table->unique(['id', 'country_id']));

        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('country_id');
            $table->uuid('service_category_id');
            $table->string('name');
            $table->boolean('enabled')->default(true);
            $table->timestampsTz();
            $table->unique(['service_category_id', 'name']);
            $table->unique(['id', 'country_id']);
            $table->foreign(['service_category_id', 'country_id'])->references(['id', 'country_id'])->on('service_categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::table('service_categories', fn (Blueprint $table) => $table->dropUnique(['id', 'country_id']));
        Schema::dropIfExists('cities');
        Schema::dropIfExists('counties');
        Schema::dropIfExists('regions');
    }
};
