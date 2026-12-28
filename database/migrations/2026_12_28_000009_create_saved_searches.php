<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->jsonb('filters');
            $table->boolean('alerts')->default(false);
            // Listings published after this have not been mentioned yet.
            $table->timestampTz('alerted_until');
            $table->timestampsTz();
            $table->index(['alerts', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
