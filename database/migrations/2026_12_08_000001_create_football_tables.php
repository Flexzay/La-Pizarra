<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ligas (ej: Premier League, LaLiga...)
        Schema::create('leagues', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('api_id')->nullable()->unique(); // id en API-Football
            $table->string('name');
            $table->string('country')->nullable();
            $table->unsignedSmallInteger('season');
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        // Equipos
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('api_id')->nullable()->unique();
            $table->string('name');
            $table->string('short_name', 5)->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        // Partidos
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('api_id')->nullable()->unique();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->foreignId('home_team_id')->constrained('teams');
            $table->foreignId('away_team_id')->constrained('teams');
            $table->dateTime('kickoff_at')->index(); // siempre en UTC
            $table->string('round')->nullable();
            $table->string('status', 10)->default('NS')->index(); // NS, 1H, HT, 2H, FT...
            $table->unsignedTinyInteger('minute')->nullable();
            $table->unsignedTinyInteger('home_goals')->nullable();
            $table->unsignedTinyInteger('away_goals')->nullable();
            $table->timestamps();
        });

        // Estadísticas de cada equipo en un partido
        Schema::create('fixture_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained();
            $table->unsignedTinyInteger('shots')->nullable();
            $table->unsignedTinyInteger('shots_on_target')->nullable();
            $table->unsignedTinyInteger('corners')->nullable();
            $table->unsignedTinyInteger('yellow_cards')->nullable();
            $table->unsignedTinyInteger('red_cards')->nullable();
            $table->unsignedTinyInteger('possession')->nullable(); // porcentaje
            $table->timestamps();
            $table->unique(['fixture_id', 'team_id']);
        });

        // Pronósticos calculados por el modelo
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('home_win', 5, 4);
            $table->decimal('draw', 5, 4);
            $table->decimal('away_win', 5, 4);
            $table->decimal('home_xg', 4, 2);   // goles esperados local
            $table->decimal('away_xg', 4, 2);   // goles esperados visitante
            $table->decimal('over_2_5', 5, 4);  // más de 2.5 goles
            $table->decimal('btts', 5, 4);      // ambos marcan
            $table->unsignedTinyInteger('likely_home');
            $table->unsignedTinyInteger('likely_away');
            $table->decimal('likely_prob', 5, 4);
            $table->unsignedSmallInteger('sample_size')->default(0);
            $table->string('model', 30);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
        Schema::dropIfExists('fixture_stats');
        Schema::dropIfExists('fixtures');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('leagues');
    }
};
