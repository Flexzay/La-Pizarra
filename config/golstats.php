<?php

return [
    // Zona horaria en la que se muestran las horas de los partidos
    'display_timezone' => env('DISPLAY_TIMEZONE', 'America/Bogota'),

    'api_football' => [
        'key' => env('API_FOOTBALL_KEY'),
        'url' => env('API_FOOTBALL_URL', 'https://v3.football.api-sports.io'),
        // IDs de liga separados por coma. Ej: 39 = Premier League, 140 = LaLiga
        'leagues' => array_values(array_filter(explode(',', (string) env('API_FOOTBALL_LEAGUES', '39,140')))),
        // Temporada (año de inicio). Vacío = se calcula sola
        'season' => env('API_FOOTBALL_SEASON'),
        // Al abrir un partido sin detalle (goles, alineaciones) se descarga solo si hoy
        // se han usado menos de estas peticiones. El plan gratis permite 100 al día.
        'details_budget' => (int) env('API_FOOTBALL_DETAILS_BUDGET', 90),
    ],

    // Parámetros del modelo de Poisson
    'model' => [
        'lookback' => 20,            // últimos N partidos de cada equipo
        'shrink' => 5.0,             // "suaviza" equipos con pocos partidos
        'max_goals' => 10,
        'min_league_matches' => 10,  // mínimo de partidos jugados en la liga para pronosticar
    ],
];
