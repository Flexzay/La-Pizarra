# ⚽ La Pizarra

Web de **estadísticas y probabilidades de fútbol**, gratis y transparente. Para cada partido calcula la probabilidad de cada resultado, los mercados de goles con líneas .5 (como las casas de apuestas) y la cuota justa. Además muestra públicamente **qué tanto acierta el modelo**.

> Desarrollado por **Ricardo Rivera**.

## Funcionalidades

- **7 ligas**: Premier League, LaLiga, Serie A, Bundesliga, Ligue 1, Primera A de Colombia y Champions League.
- **Partidos** por fecha y liga, con probabilidades 1X2 y mercados destacados en cada tarjeta.
- **Detalle del partido** con pestañas:
  - **Resumen**: el pronóstico explicado en palabras simples, cuotas de las casas y calculadora de valor.
  - **Incidencias**: goles, asistencias, tarjetas, cambios y VAR minuto a minuto.
  - **Alineaciones**: cancha con la formación, fotos, calificación de cada jugador, suplentes y DT.
  - **Pronóstico de goles**: más/menos 0.5 a 4.5, goles por equipo, ambos marcan y marcadores más probables.
  - **Corners y tarjetas**: más/menos con líneas .5 y quién saca más.
  - **Equipos**: forma, promedios y local vs. visitante.
  - **Historial**: enfrentamientos directos.
- **Value bets**: compara la mejor cuota de las casas con la cuota justa y marca las apuestas con valor. Incluye una calculadora.
- **Ligas**: tabla oficial con zonas (Champions, descenso...), fases y cuadrangulares, goleadores, asistidores y mejores de local y de visitante.
- **Equipos**: forma, local vs. visitante, gráfica de goles partido a partido.
- **Jugadores**: ficha con foto, goles, asistencias, calificación por competición y últimos partidos.
- **Aciertos**: comparación honesta del modelo, evolución mes a mes y calibración de sus porcentajes.
- **Usuarios y favoritos**: registro, inicio de sesión, equipos favoritos y filtro "Mis equipos".
- **Buscador** de equipos y ligas.
- **Modo claro y oscuro**, diseño adaptado al celular con barra de navegación inferior.

## Cómo funciona el modelo

1. Calcula la fuerza de ataque y de defensa de cada equipo respecto al promedio de su liga, como local y como visitante.
2. Con eso estima los **goles esperados (xG)** de cada equipo en el partido.
3. Con la **distribución de Poisson** calcula la probabilidad de cada marcador.
4. Sumando marcadores obtiene todos los mercados: 1X2, doble oportunidad, más/menos goles y ambos marcan.

Cada pronóstico usa **solo partidos jugados antes** de ese encuentro, para que la medición de aciertos sea honesta.

## Tecnologías

- **Laravel 13** (PHP 8.3) con Blade y componentes reutilizables
- **Tailwind CSS 4** + Vite
- **MySQL 8**
- Datos de [API-Football](https://www.api-football.com)

## Instalación local

Requisitos: PHP 8.3+, Composer, Node.js y MySQL (por ejemplo con Laragon).

```bash
git clone <url-del-repositorio> la-pizarra
cd la-pizarra
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

En el archivo `.env`, configura la base de datos (`DB_DATABASE=golstats`) y tu clave de API-Football (`API_FOOTBALL_KEY`). Después ejecuta:

```bash
php artisan migrate
php artisan football:sync --season=2024   # descarga los partidos
php artisan predictions:compute           # calcula los pronósticos
php artisan serve                         # abre http://localhost:8000
```

Para probar sin clave de API puedes cargar datos de ejemplo con equipos inventados: `php artisan db:seed --class=DemoSeeder`.

## Publicar en internet

Se puede publicar gratis en **Vercel** (con Docker) y **Aiven** (MySQL). Paso a paso en [PUBLICAR.md](PUBLICAR.md).

## Comandos útiles

| Comando | Qué hace |
|---|---|
| `php artisan football:sync --days=3` | Actualiza los partidos de los próximos días |
| `php artisan football:sync --live` | Actualiza los partidos en vivo |
| `php artisan football:details 10` | Descarga goles, tarjetas, cambios, alineaciones y estadísticas de 10 partidos terminados |
| `php artisan football:standings` | Descarga la tabla oficial de cada liga (con fases y grupos) |
| `php artisan football:players` | Descarga goleadores y asistidores de cada liga |
| `php artisan football:odds` | Descarga las cuotas de las casas para los próximos partidos |
| `php artisan predictions:compute` | Recalcula los pronósticos |
| `php artisan schedule:work` | Ejecuta las tareas automáticas |

## Aviso

Las probabilidades son estimaciones estadísticas, no garantías. Si apuestas, hazlo con responsabilidad. +18.
