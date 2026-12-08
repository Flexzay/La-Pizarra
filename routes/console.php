<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas automáticas. Para que corran en tu PC deja abierta una terminal con:
|     php artisan schedule:work
| En un servidor se usa un cron que ejecuta "php artisan schedule:run" cada minuto.
|
| Ojo con el plan gratis de API-Football (100 peticiones al día) y 7 ligas:
|  - partidos cada 6 horas    -> 4 x 7 ligas = 28 peticiones al día
|  - en vivo cada hora        -> 24 peticiones al día (1 por vez, todas las ligas juntas)
|  - detalle de 10 partidos   -> 10 peticiones al día
| Sobran unas 30 para el detalle que se descarga al abrir un partido (ver details_budget).
*/

$hasKey = fn () => filled(config('golstats.api_football.key'));

Schedule::command('football:sync --days=3')->everySixHours()->withoutOverlapping()->when($hasKey);
Schedule::command('football:sync --live')->hourly()->withoutOverlapping()->when($hasKey);
Schedule::command('football:details 10')->dailyAt('06:00')->when($hasKey);

// El modelo no gasta peticiones: se puede recalcular seguido
Schedule::command('predictions:compute')->everyFifteenMinutes()->withoutOverlapping();
