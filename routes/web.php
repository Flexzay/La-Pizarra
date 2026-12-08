<?php

use App\Http\Controllers\AccuracyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ValueController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FixtureController::class, 'index'])->name('fixtures.index');
Route::get('/partido/{fixture}', [FixtureController::class, 'show'])->name('fixtures.show');
Route::get('/ligas', [LeagueController::class, 'index'])->name('leagues.index');
Route::get('/liga/{league}', [LeagueController::class, 'show'])->name('leagues.show');
Route::get('/equipo/{team}', [TeamController::class, 'show'])->name('teams.show');
Route::get('/jugador/{apiId}', [PlayerController::class, 'show'])->whereNumber('apiId')->name('players.show');
Route::get('/valor', ValueController::class)->name('value.index');
Route::get('/aciertos', AccuracyController::class)->name('accuracy');
Route::view('/como-funciona', 'about')->name('about');
Route::get('/buscar', SearchController::class)->name('search');

// Solo para visitantes sin sesión
Route::middleware('guest')->group(function () {
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register']);
    Route::get('/ingresar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Solo para usuarios con sesión
Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
    Route::get('/favoritos', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/equipo/{team}/favorito', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
});
