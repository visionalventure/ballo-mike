<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->char('iso_code', 2)->unique();
            $table->string('name');
            $table->char('currency_code', 3);
            $table->timestampsTz();
        });

        Schema::create('jurisdiction_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->string('legal_status')->default('pending');
            $table->string('approval_reference')->nullable();
            $table->date('reviewed_on')->nullable();
            $table->date('next_review_on')->nullable();
            $table->string('policy_version')->nullable();
            $table->unsignedSmallInteger('minimum_age')->default(18);
            $table->jsonb('required_verifications')->default(DB::raw("'[\"age\",\"identity\"]'::jsonb"));
            $table->text('prohibited_categories')->nullable();
            $table->text('privacy_requirements')->nullable();
            $table->unsignedInteger('retention_days')->nullable();
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE jurisdiction_rules
                ADD CONSTRAINT jurisdiction_status_check CHECK (legal_status IN ('pending', 'approved', 'rejected')),
                ADD CONSTRAINT jurisdiction_age_check CHECK (minimum_age >= 18),
                ADD CONSTRAINT jurisdiction_enable_check CHECK (NOT enabled OR (
                    legal_status = 'approved' AND approval_reference IS NOT NULL AND reviewed_on IS NOT NULL
                    AND next_review_on IS NOT NULL AND policy_version IS NOT NULL
                ));
            SQL);

        Schema::create('service_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('enabled')->default(false);
            $table->timestampsTz();
            $table->unique(['country_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('jurisdiction_rules');
        Schema::dropIfExists('countries');
    }
};
