<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_contents', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('week')->unique(); // 4–42
            $table->string('baby_size_fruit', 60);
            $table->string('baby_size_emoji', 16);
            $table->decimal('length_cm', 5, 1);
            $table->decimal('weight_g', 7, 1);
            $table->text('baby_development');
            $table->text('mother_changes');
            $table->text('tips');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_contents');
    }
};
