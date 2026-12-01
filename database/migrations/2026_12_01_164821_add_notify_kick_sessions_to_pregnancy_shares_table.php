<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The mother chooses whether the partner also gets a push when a normal kick session
     * finishes (urgent red-flag alerts are always sent).
     */
    public function up(): void
    {
        Schema::table('pregnancy_shares', function (Blueprint $table) {
            $table->boolean('notify_kick_sessions')->default(false)->after('can_view_health');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pregnancy_shares', function (Blueprint $table) {
            $table->dropColumn('notify_kick_sessions');
        });
    }
};
