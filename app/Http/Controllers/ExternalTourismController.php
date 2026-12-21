<?php
// SAI Turismo — API del buscador de fuentes externas. Consulta únicamente registros activos importados previamente y expone su procedencia sin inventar precios ni disponibilidad.
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class ExternalTourismController extends Controller{
 // Valida filtros públicos y pagina los resultados externos (18 por página).
 public function search(Request $r){
  $v=$r->validate(['q'=>'nullable|string|max:100','category'=>'nullable|string|max:50','location'=>'nullable|string|max:100','source'=>'nullable|in:rnt,osm','page'=>'nullable|integer|min:1']);
  // Se aplican categoría, fuente, término libre y ubicación si fueron solicitados.
  $q=DB::table('tourism_external_places')->where('active',true);
  if(!empty($v['category']))$q->where('category_slug',$v['category']);
  if(!empty($v['source']))$q->where('source',$v['source']);
  if(!empty($v['q'])){
   $term=trim($v['q']);
   // Traduce palabras habituales del visitante a categorías para ampliar coincidencias.
   $aliases=['hotel'=>'alojamientos','hoteles'=>'alojamientos','posadas'=>'alojamientos','apartamentos'=>'alojamientos','alojamiento'=>'alojamientos','alojamientos'=>'alojamientos','restaurante'=>'gastronomia','restaurantes'=>'gastronomia','comida'=>'gastronomia','gastronomia'=>'gastronomia','excursion'=>'excursiones','tour'=>'excursiones','tours'=>'excursiones','transporte'=>'transporte','mulitas'=>'transporte','playas'=>'destinos','playa'=>'destinos','cultura'=>'cultura','museos'=>'cultura'];
   $alias=$aliases[Str::lower(Str::ascii($term))]??null;
   $q->where(fn($x)=>$x->where('name','like','%'.$term.'%')->orWhere('source_category','like','%'.$term.'%')->orWhere('category_slug','like','%'.$term.'%')->when($alias,fn($y)=>$y->orWhere('category_slug',$alias)));
  }
  if(!empty($v['location']))$q->where('location','like','%'.$v['location'].'%');
  // Devuelve recuento y fecha de última sincronización por fuente, de forma independiente a los filtros.
  $states=DB::table('tourism_external_places')->where('active',true)->selectRaw('source, COUNT(*) as total, MAX(collected_at) as synced_at')->groupBy('source')->get();
  return ['places'=>$q->orderBy('name')->orderBy('id')->paginate(18),'sources'=>$states];
 }
}
