<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nullable only for staff accounts created from the console.
            $table->foreignUuid('country_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('whatsapp_number')->nullable();
        });

        Schema::create('verification_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->string('reason', 1000)->nullable();
            // Paths of the encrypted images; emptied once they are deleted.
            $table->jsonb('documents');
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE verification_requests
                ADD CONSTRAINT verification_requests_status_check CHECK (status IN ('pending','approved','rejected','withdrawn'));
            CREATE UNIQUE INDEX verification_requests_one_pending ON verification_requests (user_id) WHERE status = 'pending';
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
            $table->dropColumn('whatsapp_number');
        });
    }
};
