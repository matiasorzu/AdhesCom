<?php

use App\Http\Controllers\AdhesionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\ConsultaPublicaController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PlataformaController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\ReporteAdherentesController;
use App\Http\Controllers\ReporteFinalController;
use App\Http\Controllers\RetiroController;
use App\Http\Controllers\SolicitudOrganizacionController;
use App\Http\Controllers\TesoreriaController;
use App\Http\Controllers\UnidadesController;
use App\Http\Controllers\UsuarioOrganizacionController;
use Illuminate\Support\Facades\Route;

// Página informativa, sin consultas: cada adhesión se accede solo por su enlace /a/{codigo}.
Route::view('/', 'bienvenida')->name('inicio');

// Adherente sin cuenta: sin auth. Las rutas que escriben llevan throttle por IP.
Route::controller(PublicoController::class)->name('publico.')->group(function () {
    Route::get('/a/{codigo}', 'adhesion')->name('adhesion');
    Route::post('/a/{codigo}/reservar', 'reservar')->middleware('throttle:publico')->name('reservar');
    Route::get('/a/{codigo}/comprar', 'comprar')->name('comprar');
    Route::post('/a/{codigo}/comprar', 'confirmar')->middleware('throttle:publico')->name('confirmar');
    Route::get('/compra/{codigoQr}', 'compra')->name('compra');
});

Route::get('/a/{codigo}/avance', [ConsultaPublicaController::class, 'avance'])->middleware('throttle:consulta')->name('publico.avance');

// Solicitud de organización por una persona sin cuenta.
Route::controller(SolicitudOrganizacionController::class)->prefix('solicitar-organizacion')->name('solicitudes.')->group(function () {
    Route::get('/', 'formulario')->name('formulario');
    Route::post('/', 'enviar')->middleware('throttle:5,1')->name('enviar');
    Route::get('/enviada', 'enviada')->name('enviada');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'iniciarSesion']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'cerrarSesion'])->name('logout');
    Route::get('/cambiar-password', [AuthController::class, 'mostrarCambioPassword'])->name('password.cambiar');
    Route::post('/cambiar-password', [AuthController::class, 'cambiarPassword'])->name('password.actualizar');
    Route::get('/panel', [PanelController::class, 'inicio'])->name('panel');

    // Va antes que show para que /adhesiones/create no se tome como {adhesion}.
    Route::resource('adhesiones', AdhesionController::class)
        ->except(['index', 'show'])
        ->parameters(['adhesiones' => 'adhesion'])
        ->middleware('rol:administrador_organizacion');

    Route::get('/adhesiones/{adhesion}/unidades', [UnidadesController::class, 'index'])
        ->middleware('rol:administrador_organizacion')
        ->name('adhesiones.unidades');

    Route::resource('adhesiones', AdhesionController::class)
        ->only(['index', 'show'])
        ->parameters(['adhesiones' => 'adhesion'])
        ->middleware('rol:administrador_organizacion,tesorero');

    Route::controller(RetiroController::class)
        ->middleware(['rol:encargado_retiro', 'throttle:30,1'])
        ->prefix('retiro')
        ->name('retiro.')
        ->group(function () {
            Route::get('/', 'formulario')->name('formulario');
            Route::post('/consultar', 'consultar')->name('consultar');
            Route::post('/confirmar', 'confirmar')->name('confirmar');
        });

    Route::controller(TesoreriaController::class)
        ->middleware('rol:tesorero')
        ->prefix('tesoreria')
        ->name('tesoreria.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/adhesiones/{adhesion}', 'adhesion')->name('adhesion');
            Route::post('/adhesiones/{adhesion}/extraordinarias', 'registrarExtraordinaria')->name('extraordinaria');
            Route::get('/compras/{compra}/comprobante', 'comprobante')->name('comprobante');
            Route::post('/compras/{compra}/anular', 'anular')->name('anular');
        });

    Route::get('/reportes/adherentes', [ReporteAdherentesController::class, 'index'])
        ->middleware('rol:administrador_organizacion')
        ->name('reportes.adherentes');

    Route::get('/adhesiones/{adhesion}/reporte-final', [ReporteFinalController::class, 'show'])
        ->middleware('rol:administrador_organizacion,tesorero')
        ->name('adhesiones.reporte-final');

    Route::get('/bitacora', [BitacoraController::class, 'index'])
        ->middleware('rol:administrador_organizacion')
        ->name('bitacora.index');

    Route::get('/plataforma/bitacora', [BitacoraController::class, 'plataforma'])
        ->middleware('rol:administrador_plataforma')
        ->name('plataforma.bitacora');

    // {usuario} se resuelve en el controlador, filtrado por la organización del administrador.
    Route::controller(UsuarioOrganizacionController::class)
        ->middleware('rol:administrador_organizacion')
        ->prefix('usuarios')
        ->name('usuarios.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/crear', 'crear')->name('crear');
            Route::post('/', 'guardar')->name('guardar');
            Route::post('/{usuario}/desactivar', 'desactivar')->whereNumber('usuario')->name('desactivar');
            Route::post('/{usuario}/reactivar', 'reactivar')->whereNumber('usuario')->name('reactivar');
            Route::post('/{usuario}/reenviar-credenciales', 'reenviarCredenciales')->whereNumber('usuario')->name('reenviar');
        });

    Route::controller(PlataformaController::class)
        ->middleware('rol:administrador_plataforma')
        ->prefix('plataforma')
        ->name('plataforma.')
        ->group(function () {
            Route::get('/solicitudes', 'solicitudes')->name('solicitudes');
            Route::get('/solicitudes/{solicitud}', 'solicitud')->name('solicitud');
            Route::get('/solicitudes/{solicitud}/nota', 'nota')->name('nota');
            Route::post('/solicitudes/{solicitud}/aprobar', 'aprobar')->name('aprobar');
            Route::post('/solicitudes/{solicitud}/rechazar', 'rechazar')->name('rechazar');
            Route::post('/solicitudes/{solicitud}/reenviar-credenciales', 'reenviarCredenciales')->name('reenviar');
        });
});

// Andamiaje de la Fase 1: ruta de prueba por grupo de roles.
// Reemplazar por la ruta real en las fases siguientes.
Route::view('/organizacion', 'andamiaje', ['titulo' => 'Organización'])
    ->middleware('rol:administrador_organizacion,tesorero');
