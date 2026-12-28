<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->string('dial_code', 4)->nullable();
        });

        Schema::create('gender_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('slug', 40);
            $table->boolean('enabled')->default(false);
            $table->unsignedSmallInteger('position')->default(100);
            $table->timestampsTz();
            $table->unique(['country_id', 'slug']);
            $table->unique(['id', 'country_id']);
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->uuid('gender_option_id')->nullable();
            // A listing can only use an option of its own country.
            $table->foreign(['gender_option_id', 'country_id'])->references(['id', 'country_id'])->on('gender_options');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('account_type')->nullable();
            $table->text('date_of_birth')->nullable(); // encrypted
        });

        Schema::create('saved_profiles', function (Blueprint $table) {
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['user_id', 'profile_id']);
        });

        Schema::table('agency_invitations', function (Blueprint $table) {
            // What the agency prepared for the person to take over, if anything.
            $table->string('display_name', 60)->nullable();
            $table->foreignUuid('city_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
        });

        foreach (DB::table('countries')->pluck('id') as $country) {
            foreach ([['Female', true], ['Male', true], ['Couple', true], ['Gay', false], ['Transsexual', false]] as $position => [$name, $enabled]) {
                DB::table('gender_options')->insert([
                    'id' => (string) Str::uuid7(), 'country_id' => $country, 'name' => $name, 'slug' => Str::slug($name),
                    'enabled' => $enabled, 'position' => $position, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('agency_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
            $table->dropColumn(['display_name', 'description']);
        });
        Schema::dropIfExists('saved_profiles');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['account_type', 'date_of_birth']));
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropForeign(['gender_option_id', 'country_id']);
            $table->dropColumn('gender_option_id');
        });
        Schema::dropIfExists('gender_options');
        Schema::table('countries', fn (Blueprint $table) => $table->dropColumn('dial_code'));
    }
};
