<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->cascadeOnDelete();
            $table->dateTime('logged_at');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->decimal('blood_sugar_mmol', 4, 1)->nullable();
            $table->string('sugar_context', 15)->nullable(); // puasa | selepas_makan
            $table->json('symptoms')->nullable();
            $table->unsignedTinyInteger('mood')->nullable(); // 1–5
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['pregnancy_id', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_logs');
    }
};
