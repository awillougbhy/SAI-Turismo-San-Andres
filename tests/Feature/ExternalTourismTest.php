<?php
// SAI Turismo — Pruebas de integración de las fuentes externas. Comprueban filtros territoriales y sincronización repetible sin depender de servicios reales durante la prueba.
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http};
use App\Services\ExternalTourism;

class ExternalTourismTest extends TestCase{
 use RefreshDatabase;
 // Exige SQLite temporal antes de refrescar las tablas; protege la base real.
 protected function beforeRefreshingDatabase():void{
  if(config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Solo SQLite temporal.');
 }
 // Verifica que el importador RNT no acepte otros municipios ni registros inactivos.
 public function test_rnt_limits_municipality_and_excludes_inactive():void{
  $s=app(ExternalTourism::class);
  $row=['codigo_rnt'=>'123','cod_mun'=>'88001','estado_rnt'=>'ACTIVO','razon_social_establecimiento'=>'Posada de prueba','categoria'=>'ALOJAMIENTO','sub_categoria'=>'POSADA'];
  $this->assertSame('alojamientos',$s->parseRnt($row)['category_slug']);
  $this->assertNull($s->parseRnt(array_replace($row,['cod_mun'=>'88564'])));
  $this->assertNull($s->parseRnt(array_replace($row,['estado_rnt'=>'CANCELADO'])));
 }
 // Comprueba que las coordenadas se encuentren en el rectángulo de San Andrés.
 public function test_osm_filters_coordinates():void{
  $s=app(ExternalTourism::class);
  $row=['type'=>'node','id'=>123,'lat'=>12.55,'lon'=>-81.71,'tags'=>['name'=>'Restaurante de prueba','amenity'=>'restaurant']];
  $this->assertSame('gastronomia',$s->parseOsm($row)['category_slug']);
  $this->assertNull($s->parseOsm(array_replace($row,['lat'=>4.6])));
 }
 // Simula la fuente HTTP y verifica que repetir la importación no duplique filas.
 public function test_sync_and_search_are_idempotent():void{
  Http::fake([ExternalTourism::RNT.'*'=>Http::response([['codigo_rnt'=>'123','cod_mun'=>'88001','estado_rnt'=>'ACTIVO','razon_social_establecimiento'=>'Posada de prueba','categoria'=>'ALOJAMIENTO','sub_categoria'=>'POSADA']])]);
  $s=app(ExternalTourism::class);
  $this->assertSame(1,$s->sync('rnt'));$this->assertSame(1,$s->sync('rnt'));
  $this->assertDatabaseCount('tourism_external_places',1);
  $this->getJson('/turismo/external?category=alojamientos')->assertOk()->assertJsonPath('places.total',1)->assertJsonPath('places.data.0.name','Posada de prueba');
  $this->getJson('/turismo/external?q=hoteles')->assertOk()->assertJsonPath('places.total',1);
 }
}
