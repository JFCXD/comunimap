<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportesController;

// Cierre documentado desde Android: token firmado y administrador activo.
Route::post('/reportes/{id}/solucion', [ReportesController::class, 'guardarSolucionAndroid'])
    ->whereNumber('id')->middleware('throttle:10,1');

// Endpoint utilizado por la aplicación Android para subir evidencias
Route::post('/subir-imagen-reporte', [
    ReportesController::class,
    'subirImagen'
]);