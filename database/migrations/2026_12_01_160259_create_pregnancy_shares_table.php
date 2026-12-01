<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pregnancy_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->cascadeOnDelete();
            // Null until the invitation is accepted.
            $table->foreignId('partner_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('label', 40)->default('Suami');
            $table->string('status', 10)->default('pending'); // pending | active
            // The mother chooses whether the partner may see and add health logs.
            $table->boolean('can_view_health')->default(false);
            // Only the SHA-256 hash of the invite token is stored.
            $table->char('invite_token_hash', 64)->nullable()->unique();
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['pregnancy_id', 'partner_user_id']);
            $table->index(['partner_user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pregnancy_shares');
    }
};
