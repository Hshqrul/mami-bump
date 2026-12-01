<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            // klinik_kesihatan | o&g | scan | ujian_darah | mgtt | lain
            $table->string('type', 20)->default('lain');
            $table->string('location', 160)->nullable();
            $table->dateTime('datetime');
            $table->text('notes')->nullable();
            $table->unsignedInteger('reminder_minutes_before')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['pregnancy_id', 'datetime']);
            $table->index(['reminder_sent_at', 'datetime']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
