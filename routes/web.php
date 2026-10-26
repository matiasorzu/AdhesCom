<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'bienvenida');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'iniciarSesion']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'cerrarSesion'])->name('logout');
    Route::get('/panel', [PanelController::class, 'inicio'])->name('panel');
});

// Andamiaje de la Fase 1: rutas de prueba por grupo de roles.
// Reemplazar por las rutas reales en las fases siguientes.
Route::view('/plataforma', 'andamiaje', ['titulo' => 'Plataforma'])
    ->middleware('rol:administrador_plataforma');
Route::view('/organizacion', 'andamiaje', ['titulo' => 'Organización'])
    ->middleware('rol:administrador_organizacion,tesorero');
Route::view('/retiro', 'andamiaje', ['titulo' => 'Retiro'])
    ->middleware('rol:encargado_retiro');
