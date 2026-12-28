<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('pending_review');
            $table->text('status_reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique(['id', 'country_id']);
        });

        Schema::create('agency_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestampsTz();
            $table->unique(['agency_id', 'user_id']);
        });

        Schema::create('agency_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agency_id')->constrained()->cascadeOnDelete();
            $table->string('email')->index();
            // "manager" helps run the agency. "listing" asks a person to affiliate their own listing.
            $table->string('kind');
            $table->timestampTz('expires_at');
            $table->timestampsTz();
            $table->unique(['agency_id', 'email', 'kind']);
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The owner is the listed person. Agencies never create listings for somebody else.
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('country_id');
            $table->uuid('agency_id')->nullable()->index();
            $table->string('display_name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('draft');
            $table->text('status_reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique(['id', 'country_id']);
            $table->index(['status', 'published_at']);
            $table->index(['country_id', 'status']);
            $table->foreign('country_id')->references('id')->on('countries');
            $table->foreign(['agency_id', 'country_id'])->references(['id', 'country_id'])->on('agencies');
        });

        Schema::create('profile_locations', function (Blueprint $table) {
            $table->uuid('profile_id');
            $table->uuid('city_id');
            $table->uuid('country_id');
            $table->boolean('is_primary')->default(false);
            $table->primary(['profile_id', 'city_id']);
            $table->index('city_id');
            $table->foreign(['profile_id', 'country_id'])->references(['id', 'country_id'])->on('profiles')->cascadeOnDelete();
            $table->foreign(['city_id', 'country_id'])->references(['id', 'country_id'])->on('cities')->cascadeOnDelete();
        });

        Schema::create('profile_services', function (Blueprint $table) {
            $table->uuid('profile_id');
            $table->uuid('service_id');
            $table->uuid('country_id');
            $table->primary(['profile_id', 'service_id']);
            $table->index('service_id');
            $table->foreign(['profile_id', 'country_id'])->references(['id', 'country_id'])->on('profiles')->cascadeOnDelete();
            $table->foreign(['service_id', 'country_id'])->references(['id', 'country_id'])->on('services')->cascadeOnDelete();
        });

        Schema::create('rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->timestampsTz();
        });

        Schema::create('profile_contact_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained()->cascadeOnDelete();
            $table->string('method');
            $table->text('value'); // encrypted by the model
            $table->boolean('is_public')->default(false);
            $table->timestampsTz();
            $table->unique(['profile_id', 'method']);
        });

        Schema::create('profile_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->uuid('actor_id')->nullable();
            $table->text('reason')->nullable();
            $table->timestampTz('created_at');
            $table->index(['profile_id', 'created_at']);
        });

        Schema::create('verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('subject');
            $table->string('type');
            $table->string('status')->default('pending');
            $table->string('provider');
            $table->unsignedSmallInteger('verified_age_over')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('site_pages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('body');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('published')->default(false);
            $table->timestampsTz();
        });

        Schema::create('consent_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('document');
            $table->unsignedInteger('version');
            $table->timestampTz('created_at');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE profiles ADD CONSTRAINT profiles_status_check CHECK (status IN
                ('draft','pending_review','approved','published','rejected','suspended','archived','expired'));
            ALTER TABLE agencies ADD CONSTRAINT agencies_status_check CHECK (status IN
                ('pending_review','approved','rejected','suspended'));
            ALTER TABLE agency_members ADD CONSTRAINT agency_members_role_check CHECK (role IN ('owner','manager'));
            ALTER TABLE agency_invitations ADD CONSTRAINT agency_invitations_kind_check CHECK (kind IN ('manager','listing'));
            ALTER TABLE verifications
                ADD CONSTRAINT verifications_type_check CHECK (type IN ('age','identity','business','listing')),
                ADD CONSTRAINT verifications_status_check CHECK (status IN ('pending','approved','rejected','revoked'));
            CREATE UNIQUE INDEX profile_locations_one_primary ON profile_locations (profile_id) WHERE is_primary;
            SQL);
    }

    public function down(): void
    {
        foreach (['consent_logs', 'site_pages', 'verifications', 'profile_status_history', 'profile_contact_preferences',
            'rates', 'profile_services', 'profile_locations', 'profiles', 'agency_invitations', 'agency_members', 'agencies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
