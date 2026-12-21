
<?php
// SAI Turismo — Rutas web: página inicial React y módulos de turismo y fuentes externas.

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('app');
});

require __DIR__.'/tourism.php';

require __DIR__.'/tourism-external.php';
