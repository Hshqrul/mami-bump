<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kick_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->cascadeOnDelete();
            // Generated on the device so offline sessions can be synced exactly once.
            $table->uuid('client_uuid')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->unsignedSmallInteger('kick_count')->default(0);
            $table->json('kick_timestamps')->nullable();
            $table->timestamps();

            $table->unique(['pregnancy_id', 'client_uuid']);
            $table->index(['pregnancy_id', 'started_at']);
        });

        Schema::create('contraction_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_uuid')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['pregnancy_id', 'client_uuid']);
            $table->index(['pregnancy_id', 'started_at']);
        });

        Schema::create('contractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contraction_session_id')->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->index(['contraction_session_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractions');
        Schema::dropIfExists('contraction_sessions');
        Schema::dropIfExists('kick_sessions');
    }
};
