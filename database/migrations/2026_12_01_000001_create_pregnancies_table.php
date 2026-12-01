<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('lmp_date');
            $table->date('edd_date');
            $table->string('edd_source', 10)->default('lmp'); // lmp | doctor
            $table->string('baby_nickname', 60)->nullable();
            $table->string('status', 12)->default('active'); // active | delivered | ended
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancies');
    }
};
