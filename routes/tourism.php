<?php
// SAI Turismo — Mapa de endpoints del portal: las consultas públicas no requieren cuenta y las acciones privadas pasan por middleware auth y autorización de rol del controlador.
use App\Http\Controllers\TourismController as C;
use Illuminate\Support\Facades\Route;
// Sirve el contenedor React de Laravel; la ruta también actúa como entrada de autenticación.
Route::get('/portal',fn()=>view('app'))->name('login');
Route::prefix('turismo')->controller(C::class)->group(function(){
    // Endpoints de lectura y descubrimiento disponibles sin autenticación.
    Route::get('/state','state');
    Route::get('/catalog','catalog');
    Route::get('/guide','guide');
    Route::get('/guide/{slug}','guideDetail')->where('slug','[a-z0-9-]+');
    Route::get('/services/{id}','detail')->whereNumber('id')->middleware('throttle:60,1');
    // Registro, ingreso y recomendaciones con límites de frecuencia.
    Route::post('/register','register')->middleware('throttle:6,1');
    Route::post('/login','login')->middleware('throttle:6,1');
    Route::post('/recommend','recommend')->middleware('throttle:20,1');
    // Rutas que dependen de una sesión iniciada; el controlador aplica restricciones por rol.
    Route::middleware('auth')->group(function(){
        Route::post('/logout','logout');
        Route::post('/profile','profile');
        Route::get('/personal','personal');
        Route::post('/favorites/{id}','favorite')->whereNumber('id');
        Route::post('/reviews/{id}','review')->whereNumber('id')->middleware('throttle:10,1');
        Route::post('/plans/{id}','plan')->whereNumber('id');
        Route::delete('/plans/{id}','removePlan')->whereNumber('id');
        // Gestión del catálogo, edición del prestador y moderación administrativa.
        Route::get('/manage','manage');
        Route::post('/manage','saveService');
        Route::put('/manage/{id}','saveService')->whereNumber('id');
        Route::post('/moderate/{entity}/{id}','moderate')->whereNumber('id');
        // Administración de las experiencias y sus asociaciones.
        Route::get('/guide-admin','guideAdmin');
        Route::post('/guide-admin','saveExperience');
        Route::put('/guide-admin/{id}','saveExperience')->whereNumber('id');
        Route::delete('/guide-admin/{id}','deleteExperience')->whereNumber('id');
        // Indicadores y descarga de reporte autorizados por rol.
        Route::get('/stats','stats');
        Route::get('/report','report');
    });
});
