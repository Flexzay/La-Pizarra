# ⚽ La Pizarra

Web de **estadísticas y probabilidades de fútbol**, gratis y transparente. Para cada partido calcula la probabilidad de cada resultado, los mercados de goles con líneas .5 (como las casas de apuestas) y la cuota justa. Además muestra públicamente **qué tanto acierta el modelo**.

> Desarrollado por **Ricardo Rivera**.

## Funcionalidades

- **Partidos** por fecha y liga, con probabilidades 1X2 y mercados destacados en cada tarjeta.
- **Detalle del partido** con pestañas:
  - **Resumen**: el pronóstico explicado en palabras simples. Si el partido ya se jugó, cada pronóstico dice si acertó o falló.
  - **Goles**: más/menos 0.5 a 4.5 goles, goles por equipo, ambos marcan y marcadores más probables.
  - **Equipos**: forma reciente y promedios (goles, tiros, corners, tarjetas).
  - **Historial**: enfrentamientos directos.
- **Ligas**: tabla de posiciones calculada, tendencias de goles y resultados.
- **Equipos**: forma, promedios y con qué frecuencia sus partidos superan cada línea de goles.
- **Aciertos**: comparación honesta del modelo contra apostar siempre al local y contra elegir al azar.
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

## Comandos útiles

| Comando | Qué hace |
|---|---|
| `php artisan football:sync --days=3` | Actualiza los partidos de los próximos días |
| `php artisan football:sync --live` | Actualiza los partidos en vivo |
| `php artisan football:details 10` | Descarga goles, tarjetas, cambios, alineaciones y estadísticas de 10 partidos terminados |
| `php artisan predictions:compute` | Recalcula los pronósticos |
| `php artisan schedule:work` | Ejecuta las tareas automáticas |

## Aviso

Las probabilidades son estimaciones estadísticas, no garantías. Si apuestas, hazlo con responsabilidad. +18.
