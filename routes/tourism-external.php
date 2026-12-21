<?php
// SAI Turismo — Ruta pública de búsqueda de registros externos con limitación de solicitudes.
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExternalTourismController;
Route::get('/turismo/external', [ExternalTourismController::class,'search'])->middleware('throttle:60,1');
