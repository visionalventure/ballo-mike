<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained()->restrictOnDelete();
            $table->string('reason');
            $table->string('details', 2000)->nullable();
            // Encrypted, optional, and cleared on closing unless the account was closed.
            $table->text('reporter_email')->nullable();
            $table->string('outcome')->nullable();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();
            $table->index(['resolved_at', 'created_at']);
            $table->index(['profile_id', 'resolved_at']);
        });
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_reason_check
            CHECK (reason IN ('underage','forced','not_consented','fake','other'))");

        // Hides a listing while a serious report is checked, whatever its status.
        Schema::table('profiles', fn (Blueprint $table) => $table->timestampTz('hidden_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn('hidden_at'));
        Schema::dropIfExists('reports');
    }
};
