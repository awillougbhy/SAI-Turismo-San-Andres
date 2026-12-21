<?php
// SAI Turismo — Integración de fuentes abiertas: Registro Nacional de Turismo (RNT) y OpenStreetMap (OSM). Normaliza, filtra y almacena los registros para permitir búsquedas locales sin consultar la web por cada visita.
namespace App\Services;
use Illuminate\Support\Facades\{DB,Http,Cache};
use Illuminate\Support\Str;
use RuntimeException;
class ExternalTourism {
 // Fuentes oficiales y endpoint Overpass utilizado para la importación.
 public const RNT='https://www.datos.gov.co/resource/thwd-ivmp.json';
 public const RNT_PAGE='https://www.datos.gov.co/Comercio-Industria-y-Turismo/Registro-Nacional-de-Turismo-RNT/thwd-ivmp';
 public const OVERPASS='https://overpass.osm.lat/api/interpreter';
 // Retira etiquetas HTML, espacios extremos y limita las longitudes de textos externos.
 private function clean($v,int $max=255):string {return Str::limit(trim(strip_tags((string)$v)),$max,'');}
 // Convierte las categorías del registro a las categorías propias del portal; usa otros cuando no hay coincidencia.
 public function rntCategory(string $s):string{
  $s=Str::lower(Str::ascii($s));
  if(preg_match('/alojamiento|hotel|posada|vivienda turistica|apartahotel|hostal|campamento|apartamento/',$s))return 'alojamientos';
  if(preg_match('/gastronom|restaurante|alimentos|bares|gastrobar|bar /',$s))return 'gastronomia';
  if(preg_match('/transporte|arrendador|vehicul|alquiler de carro/',$s))return 'transporte';
  if(preg_match('/agencia|guia|excursion|buceo|turismo de aventura/',$s))return 'excursiones';
  if(preg_match('/museo|cultura|patrimonio/',$s))return 'cultura';
  if(preg_match('/parque|atractivo|tematico/',$s))return 'destinos';
  return 'otros';
 }
 // Normaliza una fila RNT; rechaza nombres vacíos, identificadores inválidos, registros inactivos y municipios distintos de San Andrés.
 public function parseRnt(array $r):?array {
  $id=(string)($r['codigo_rnt']??''); $name=$this->clean($r['razon_social_establecimiento']??'');
  if(!ctype_digit($id)||!$name||in_array(Str::lower($name),['sin dato','no registra','n/a']))return null;
  if((string)($r['cod_mun']??'')!=='88001'||strtoupper(trim((string)($r['estado_rnt']??'')))!=='ACTIVO')return null;
  $cat=$this->clean(($r['categoria']??'').' / '.($r['sub_categoria']??''),200);
  return ['source'=>'rnt','external_id'=>$id,'name'=>$name,'category_slug'=>$this->rntCategory($cat),'source_category'=>$cat,'location'=>'San Andrés','lat'=>null,'lon'=>null,'source_url'=>self::RNT_PAGE];
 }
 // Interpreta nodos, vías y relaciones con nombre. Aplica un rectángulo geográfico de la isla antes de clasificar.
 public function parseOsm(array $e):?array{
  $t=$e['tags']??[];$name=$this->clean($t['name']??'');
  $type=$e['type']??'';$id=(string)($e['id']??'');
  if(!$name||!in_array($type,['node','way','relation'],true)||!ctype_digit($id))return null;
  $lat=$e['lat']??$e['center']['lat']??null;$lon=$e['lon']??$e['center']['lon']??null;
  if(!is_numeric($lat)||!is_numeric($lon)||$lat<12.44||$lat>12.63||$lon< -81.78||$lon> -81.64)return null;
  $tourism=$t['tourism']??'';$amenity=$t['amenity']??'';$shop=$t['shop']??'';$leisure=$t['leisure']??'';
  // Relaciona etiquetas OSM (turismo, servicios, comercios y patrimonio) con categorías internas.
  $category=match(true){
   in_array($tourism,['hotel','guest_house','hostel','apartment','motel','resort','camp_site'],true)=>'alojamientos',
   in_array($amenity,['restaurant','cafe','fast_food','bar','pub','ice_cream'],true)=>'gastronomia',
   in_array($amenity,['car_rental','bicycle_rental','boat_rental','taxi','ferry_terminal'],true)=>'transporte',
   $shop==='travel_agency'||$leisure==='dive_centre'=> 'excursiones',
   in_array($tourism,['museum','gallery'],true)||isset($t['historic'])||$amenity==='arts_centre'=>'cultura',
   in_array($tourism,['attraction','viewpoint','theme_park','aquarium'],true)||($t['natural']??'')==='beach'=>'destinos',
   default=>'otros'
  };
  $street=$this->clean($t['addr:street']??'',160);
  $location=$street?$street.', San Andrés':'San Andrés';
  return ['source'=>'osm','external_id'=>$type.'/'.$id,'name'=>$name,'category_slug'=>$category,'source_category'=>$this->clean($tourism?:($amenity?:($shop?:($leisure?:($t['historic']??$t['natural']??'')))),200),'location'=>$location,'lat'=>$lat,'lon'=>$lon,'source_url'=>'https://www.openstreetmap.org/'.$type.'/'.$id];
 }
 // Consulta el conjunto abierto por páginas de 1000 registros, con filtro explícito de municipio y estado.
 public function fetchRnt():array {
  $rows=[];$offset=0;$limit=1000;
  // Acumula elementos por identificador; un límite preventivo evita una paginación interminable.
  do {
   $res=Http::acceptJson()->timeout(35)->get(self::RNT,[
    '$select'=>'codigo_rnt,cod_mun,estado_rnt,razon_social_establecimiento,categoria,sub_categoria',
    '$where'=>"cod_mun = '88001' AND estado_rnt = 'ACTIVO'",
    '$order'=>'codigo_rnt ASC', '$limit'=>$limit,'$offset'=>$offset,
   ])->throw()->json();
   if(!is_array($res)||!array_is_list($res))throw new RuntimeException('Respuesta RNT no válida');
   foreach($res as $r){$p=$this->parseRnt($r);if($p)$rows[$p['external_id']]=$p;}
   $offset+=count($res);
   if($offset>50000)throw new RuntimeException('RNT: límite preventivo de paginación');
  }while(count($res)===$limit);
  return array_values($rows);
 }
 // Construye la consulta espacial Overpass para establecimientos y atractivos con etiquetas conocidas.
 public function fetchOsm():array{
  $bbox='(12.44,-81.78,12.63,-81.64)';
  $query='[out:json][timeout:45];('.
   'nwr["name"]["tourism"~"^(hotel|guest_house|hostel|apartment|motel|resort|camp_site|museum|gallery|attraction|viewpoint|theme_park|aquarium)$"]'.$bbox.';'.
   'nwr["name"]["amenity"~"^(restaurant|cafe|fast_food|bar|pub|ice_cream|car_rental|bicycle_rental|boat_rental|taxi|ferry_terminal|arts_centre)$"]'.$bbox.';'.
   'nwr["name"]["shop"="travel_agency"]'.$bbox.';nwr["name"]["leisure"="dive_centre"]'.$bbox.';nwr["name"]["historic"]'.$bbox.';nwr["name"]["natural"="beach"]'.$bbox.';);out center;';
  $res=null;$last=null;
  // Prueba un endpoint alternativo si el principal no responde; no acepta resultados incompletos.
  foreach([self::OVERPASS,'https://overpass-api.de/api/interpreter'] as $endpoint){
   try{
    $candidate=Http::asForm()->withHeaders(['User-Agent'=>'TurismoSanAndresAcademicPrototype/2.0'])->connectTimeout(8)->timeout(70)->post($endpoint,['data'=>$query])->throw()->json();
    if(!is_array($candidate)||!isset($candidate['elements'])||isset($candidate['remark']))throw new RuntimeException('Respuesta OSM incompleta');
    $res=$candidate;break;
   }catch(\Throwable $e){$last=$e;}
  }
  if($res===null)throw new RuntimeException('No se pudo consultar OpenStreetMap: '.($last?->getMessage()??'error desconocido'));
  $rows=[];foreach($res['elements'] as $e){$p=$this->parseOsm($e);if($p)$rows[$p['external_id']]=$p;}
  return array_values($rows);
 }
 // Bloquea importaciones simultáneas de la misma fuente. Conserva la última carga si la nueva no produce registros utilizables.
 public function sync(string $source):int {
  return Cache::lock('tourism-sync-'.$source,1800)->block(2,function()use($source){
   $rows=match($source){'rnt'=>$this->fetchRnt(),'osm'=>$this->fetchOsm(),default=>throw new RuntimeException('Fuente inválida')};
   if(!$rows)throw new RuntimeException('La fuente no devolvió datos utilizables. Se conserva la última importación.');
   $now=now();
   // Desactiva el inventario previo y actualiza lotes de 200 registros por clave fuente e ID en una transacción atómica.
   DB::transaction(function()use($source,$rows,$now){
    DB::table('tourism_external_places')->where('source',$source)->update(['active'=>false]);
    foreach(array_chunk($rows,200) as $batch){
     $batch=array_map(fn($r)=>$r+['active'=>true,'collected_at'=>$now,'created_at'=>$now,'updated_at'=>$now],$batch);
     DB::table('tourism_external_places')->upsert($batch,['source','external_id'],['name','category_slug','source_category','location','lat','lon','source_url','active','collected_at','updated_at']);
    }
   });
   return count($rows);
  });
 }
}
