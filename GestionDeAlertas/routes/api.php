<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportesController;

// Endpoint utilizado por la aplicación Android para subir evidencias
Route::post('/subir-imagen-reporte', [
    ReportesController::class,
    'subirImagen'
]);

// Registro de soluciones desde la API PHP existente.
Route::post('/reportes/{id}/solucion', [ReportesController::class, 'guardarSolucionDesdeApi'])->whereNumber('id');
