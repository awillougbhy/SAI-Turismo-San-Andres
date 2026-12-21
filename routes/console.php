<?php
// SAI Turismo — Registra los comandos de Artisan; incluye las tareas de administración e importación.

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

require __DIR__.'/tourism-console.php';

require __DIR__.'/tourism-external-console.php';
