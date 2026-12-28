<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Restrict: a listing cannot be purged while its files might be left behind.
            $table->foreignUuid('profile_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('processing');
            $table->string('reason', 1000)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('sha256', 64)->index();
            $table->bigInteger('phash')->nullable();
            $table->uuid('duplicate_of')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->timestampTz('owner_approved_at')->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->index(['profile_id', 'status', 'position']);
        });

        // Added afterwards: the primary key it refers to must exist first.
        Schema::table('media', fn (Blueprint $table) => $table->foreign('duplicate_of')->references('id')->on('media')->nullOnDelete());

        DB::statement("ALTER TABLE media ADD CONSTRAINT media_status_check
            CHECK (status IN ('processing','pending','approved','rejected','failed','held','removed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
