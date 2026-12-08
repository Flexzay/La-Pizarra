<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla de posiciones oficial (por grupo o fase: Apertura, Finalización, fase de liga...)
        Schema::create('standings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->string('group');
            $table->unsignedSmallInteger('group_order')->default(0);
            $table->unsignedSmallInteger('rank');
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('points');
            $table->unsignedSmallInteger('played');
            $table->unsignedSmallInteger('won');
            $table->unsignedSmallInteger('drawn');
            $table->unsignedSmallInteger('lost');
            $table->unsignedSmallInteger('gf');
            $table->unsignedSmallInteger('ga');
            $table->string('form')->nullable();
            $table->string('description')->nullable();
            $table->json('home')->nullable();
            $table->json('away')->nullable();
            $table->timestamps();
            $table->unique(['league_id', 'group', 'team_id']);
        });

        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('api_id')->unique();
            $table->string('name');
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nationality')->nullable();
            $table->string('height')->nullable();
            $table->string('position')->nullable();
            $table->timestamp('synced_at')->nullable(); // última vez que se descargó su ficha completa
            $table->timestamps();
        });

        // Estadísticas de un jugador en una liga y un equipo (temporada importada)
        Schema::create('player_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('appearances')->default(0);
            $table->unsignedSmallInteger('lineups')->default(0);
            $table->unsignedInteger('minutes')->default(0);
            $table->decimal('rating', 4, 2)->nullable();
            $table->unsignedSmallInteger('goals')->default(0);
            $table->unsignedSmallInteger('assists')->default(0);
            $table->unsignedSmallInteger('shots')->default(0);
            $table->unsignedSmallInteger('shots_on')->default(0);
            $table->unsignedSmallInteger('key_passes')->default(0);
            $table->unsignedSmallInteger('yellow')->default(0);
            $table->unsignedSmallInteger('red')->default(0);
            $table->unsignedSmallInteger('penalties')->default(0);
            $table->timestamps();
            $table->unique(['player_id', 'league_id', 'team_id']);
        });

        // Cuotas de las casas de apuestas. market: "1x2.1", "total.2.5.over", "btts.yes", "double.1X"...
        Schema::create('odds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->string('bookmaker');
            $table->string('market');
            $table->decimal('odd', 7, 2);
            $table->timestamps();
            $table->unique(['fixture_id', 'bookmaker', 'market']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odds');
        Schema::dropIfExists('player_stats');
        Schema::dropIfExists('players');
        Schema::dropIfExists('standings');
    }
};
