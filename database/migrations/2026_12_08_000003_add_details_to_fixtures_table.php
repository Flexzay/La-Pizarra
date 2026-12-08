<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Incidencias (goles, tarjetas, cambios) y alineaciones de cada partido, guardadas como JSON */
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->json('events')->nullable()->after('away_goals');
            $table->json('lineups')->nullable()->after('events');
            $table->unsignedTinyInteger('ht_home_goals')->nullable()->after('lineups');
            $table->unsignedTinyInteger('ht_away_goals')->nullable()->after('ht_home_goals');
            $table->timestamp('details_synced_at')->nullable()->after('ht_away_goals');
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropColumn(['events', 'lineups', 'ht_home_goals', 'ht_away_goals', 'details_synced_at']);
        });
    }
};
