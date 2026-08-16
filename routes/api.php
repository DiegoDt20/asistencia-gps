<?php

use App\Http\Controllers\Trabajador\AuthController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\TrabajadorAdminController;

// ============ APP DEL TRABAJADOR ============

// Rutas públicas (con rate limiting: máx 10 intentos/minuto por IP)
Route::prefix('trabajador')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');
    Route::post('/olvide-pin', [AuthController::class, 'olvidePinSolicitar'])
        ->middleware('throttle:5,1');
});

// Rutas protegidas (requieren token)
Route::prefix('trabajador')->middleware('auth.trabajador')->group(function () {
    Route::post('/consentimiento', [AuthController::class, 'aceptarConsentimiento']);
    Route::post('/cambiar-pin', [AuthController::class, 'cambiarPin']);
    Route::post('/logout', [AuthController::class, 'logout']);
    // Marcaciones
    Route::post('/marcar', [\App\Http\Controllers\Trabajador\MarcacionController::class, 'marcar'])
        ->middleware('throttle:20,1');
    Route::post('/urgencia', [\App\Http\Controllers\Trabajador\MarcacionController::class, 'urgencia'])
        ->middleware('throttle:5,1');
    Route::get('/estado-hoy', [\App\Http\Controllers\Trabajador\MarcacionController::class, 'estadoHoy']);
    Route::get('/historial', [\App\Http\Controllers\Trabajador\MarcacionController::class, 'historial']);
    // Permisos y urgencias del trabajador
    Route::get('/permisos', [\App\Http\Controllers\Trabajador\PermisoController::class, 'index']);
    Route::post('/permisos', [\App\Http\Controllers\Trabajador\PermisoController::class, 'store']);
    Route::get('/mis-urgencias', [\App\Http\Controllers\Trabajador\PermisoController::class, 'misUrgencias']);
    Route::post('/urgencias/{urgencia}/justificar', [\App\Http\Controllers\Trabajador\PermisoController::class, 'justificarUrgencia']);
});

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout']);

    // Gestión de trabajadores (RF 4)
    Route::get('/trabajadores', [TrabajadorAdminController::class, 'index']);
    Route::post('/trabajadores', [TrabajadorAdminController::class, 'store']);
    Route::get('/trabajadores/{trabajador}', [TrabajadorAdminController::class, 'show']);
    Route::put('/trabajadores/{trabajador}', [TrabajadorAdminController::class, 'update']);
    Route::post('/trabajadores/{trabajador}/estado', [TrabajadorAdminController::class, 'cambiarEstado']);
    Route::post('/trabajadores/{trabajador}/resetear-pin', [TrabajadorAdminController::class, 'resetearPin']);
    Route::post('/trabajadores/{trabajador}/desbloquear', [TrabajadorAdminController::class, 'desbloquear']);

    // Permisos y urgencias (RF 6 y 7)
    Route::get('/permisos', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'index']);
    Route::post('/permisos', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'store']);
    Route::post('/permisos/{permiso}/aprobar', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'aprobar']);
    Route::post('/permisos/{permiso}/rechazar', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'rechazar']);
    Route::get('/urgencias', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'urgencias']);
    Route::get('/urgencias/conteo', [\App\Http\Controllers\Admin\PermisoAdminController::class, 'conteoUrgencias']);

    // Reportes (RF 8)
    Route::get('/reportes', [\App\Http\Controllers\Admin\ReporteController::class, 'generar']);
    Route::get('/reportes/diario', [\App\Http\Controllers\Admin\ReporteController::class, 'diario']);
    Route::get('/reportes/semanal', [\App\Http\Controllers\Admin\ReporteController::class, 'semanal']);
    Route::get('/reportes/mensual', [\App\Http\Controllers\Admin\ReporteController::class, 'mensual']);
    // Exportación (RF 8.4)
    Route::get('/reportes/exportar/excel', [\App\Http\Controllers\Admin\ExportController::class, 'excel']);
    Route::get('/reportes/exportar/pdf', [\App\Http\Controllers\Admin\ExportController::class, 'pdf']);
    Route::get('/reportes/trabajador/{trabajadorId}', [\App\Http\Controllers\Admin\ReporteController::class, 'detalleTrabajador']);

    // Dashboard, mapa, auditoría y configuración
    Route::get('/resumen', [\App\Http\Controllers\Admin\DashboardController::class, 'resumen']);
    Route::get('/mapa/ahora', [\App\Http\Controllers\Admin\DashboardController::class, 'mapaAhora']);
    Route::get('/mapa/historico', [\App\Http\Controllers\Admin\DashboardController::class, 'mapaHistorico']);
    Route::get('/auditoria', [\App\Http\Controllers\Admin\DashboardController::class, 'auditoria']);
    Route::get('/configuracion', [\App\Http\Controllers\Admin\DashboardController::class, 'configuracion']);
    Route::post('/configuracion', [\App\Http\Controllers\Admin\DashboardController::class, 'guardarConfiguracion']);

    
});