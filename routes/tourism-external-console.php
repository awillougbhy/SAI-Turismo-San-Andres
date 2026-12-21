<?php
// SAI Turismo — Comando de sincronización manual/automática de fuentes públicas; la tarea se programa diariamente.
use Illuminate\Support\Facades\{Artisan,Schedule};
use App\Services\ExternalTourism;
// Acepta all, rnt u osm; reporta el resultado de cada fuente por separado.
Artisan::command('turismo:sync-external {--source=all}',function(){
 $source=$this->option('source');
 if(!in_array($source,['all','rnt','osm'],true)){$this->error('Usa all, rnt u osm');return 1;}
 $errors=0;
 foreach($source==='all'?['rnt','osm']:[$source] as $s){
  $this->info('Consultando '.$s.'...');
  try{$count=app(ExternalTourism::class)->sync($s);$this->info($s.': '.$count.' registros sincronizados.');}
  catch(\Throwable $e){$errors++;$this->error($s.': '.$e->getMessage());}
 }
 return $errors?1:0;
})->purpose('Sincronizar fuentes de información turística abiertas');
// La programación requiere que el planificador de Laravel esté en ejecución.
Schedule::command('turismo:sync-external')->dailyAt('03:00')->withoutOverlapping(120);
