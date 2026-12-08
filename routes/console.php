<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas automáticas. Para que corran en tu PC deja abierta una terminal con:
|     php artisan schedule:work
| En un servidor se usa un cron que ejecuta "php artisan schedule:run" cada minuto.
|
| Ojo con el plan gratis de API-Football (unas 100 peticiones al día):
|  - sync cada 2 horas  -> 12 peticiones por liga al día
|  - en vivo cada 30 min -> 48 peticiones al día
|  - estadísticas: 10 al día
*/

$hasKey = fn () => filled(config('golstats.api_football.key'));

Schedule::command('football:sync --days=3')->everyTwoHours()->withoutOverlapping()->when($hasKey);
Schedule::command('football:sync --live')->everyThirtyMinutes()->withoutOverlapping()->when($hasKey);
Schedule::command('football:sync --days=1 --stats=10')->dailyAt('06:00')->when($hasKey);

// El modelo no gasta peticiones: se puede recalcular seguido
Schedule::command('predictions:compute')->everyFifteenMinutes()->withoutOverlapping();
