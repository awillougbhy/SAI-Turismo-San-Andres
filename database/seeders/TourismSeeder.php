<?php
// SAI Turismo — Carga las categorías, fichas ficticias y experiencias de ejemplo con fines de visualización; no representa disponibilidad comercial confirmada.
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TourismSeeder extends Seeder {
    public function run(): void {
        $now=now();
        // Define las seis categorías base con nombres e imágenes.
        $categories=[
            ['alojamientos','Alojamientos','Accommodation','/images/alojamientos/hotel.webp','Weh fi Stie'],
            ['gastronomia','Gastronomía','Food and drink','/images/restaurantes/rondon.jpg','Fuud'],
            ['excursiones','Excursiones','Excursions','/images/excursiones/johnny-cay.webp','Ekskorshan'],
            ['transporte','Transporte','Transport','/images/transporte/mulita.jpg','Transpuot'],
            ['destinos','Lugares turísticos','Attractions','/images/destinos/rocky-cay.jpg','Pleis fi Vizit'],
            ['cultura','Cultura raizal','Raizal culture','/images/cultura/casa-islena.jpg','Raizal Kolcha'],
        ];
        foreach($categories as [$slug,$name,$en,$image,$icr]) { // name_icr: Kriol en borrador, pendiente de validación
            DB::table('tourism_categories')->updateOrInsert(['slug'=>$slug],['name'=>$name,'name_en'=>$en,'name_icr'=>$icr,'image'=>$image,'updated_at'=>$now,'created_at'=>$now]);
        }
        $email='catalogo-demo@example.invalid';
        $provider=DB::table('users')->where('email',$email)->first();
        if (!$provider) {
            $id=DB::table('users')->insertGetId(['name'=>'Catálogo demostrativo','email'=>$email,'password'=>Hash::make(Str::random(48)),'role'=>'prestador','created_at'=>$now,'updated_at'=>$now]);
        } else $id=$provider->id;
        // Conjunto de fichas ilustrativas marcadas como demo; se excluyen de las estadísticas de interés.
        $examples=[
            ['alojamientos','Posada caribeña (ejemplo)','Caribbean guesthouse (example)','Alojamiento de muestra con capacidad para dos visitantes.','Sample accommodation for two visitors.','San Andrés',150000,2],
            ['alojamientos','Apartamento turístico (ejemplo)','Holiday flat (example)','Alojamiento de muestra para familias.','Sample family accommodation.','San Andrés',240000,4],
            ['gastronomia','Rondón por encargo (ejemplo)','Rundown to order (example)','Ficha de muestra: rondón preparado bajo pedido cualquier día.','Sample listing: rundown cooked to order any day.','San Andrés',50000,10],
            ['gastronomia','Pescado frito del día (ejemplo)','Catch of the day, fried (example)','Ficha de muestra de pescado frito con patacón.','Sample fried fish with patacón listing.','San Andrés',40000,8],
            ['gastronomia','Rondón tradicional (ejemplo)','Traditional rondón (example)','Ficha de muestra de gastronomía isleña.','Sample island food listing.','San Andrés',45000,8],
            ['excursiones','Excursión a Johnny Cay (ejemplo)','Johnny Cay excursion (example)','Actividad de muestra, sujeta a condiciones del operador.','Sample excursion subject to operator conditions.','Johnny Cay',85000,6],
            ['transporte','Alquiler de mulita (ejemplo)','Golf cart hire (example)','Oferta de transporte de muestra.','Sample transport listing.','San Andrés',180000,4],
            ['destinos','Visita a Rocky Cay (ejemplo)','Rocky Cay visit (example)','Referencia de un lugar turístico de la isla.','Example island attraction.','Rocky Cay',0,10],
            ['cultura','Recorrido cultural isleño (ejemplo)','Island heritage visit (example)','Actividad de muestra sobre el patrimonio raizal.','Sample Raizal heritage activity.','San Andrés',35000,6],
        ];
        foreach($examples as [$slug,$title,$en,$desc,$descEn,$location,$price,$capacity]) {
            $c=DB::table('tourism_categories')->where('slug',$slug)->first();
            if(!DB::table('tourism_services')->where('provider_id',$id)->where('title',$title)->exists())
                DB::table('tourism_services')->insert(['provider_id'=>$id,'category_id'=>$c->id,'title'=>$title,'title_en'=>$en,'description'=>$desc,'description_en'=>$descEn,'location'=>$location,'price'=>$price,'conditions'=>'Datos ilustrativos; no representan una oferta comercial verificada.','image'=>$c->image,'capacity'=>$capacity,'available'=>true,'status'=>'approved','demo'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
        $this->guide($id,$now);
        // Sustituye las imágenes genéricas de las fichas demo por ilustraciones propias.
        $this->call(DemoImagesSeeder::class);
    }

    // Guía de experiencias y horarios de las fichas de ejemplo (datos ilustrativos).
    // Asocia experiencias a fichas de ejemplo y define horarios ilustrativos.
    private function guide(int $providerId,$now): void {
        $experiences=[
            // [categoría, slug, nombre, name_en, name_icr, descripción, description_en, consejo, tip_en]
            ['gastronomia','rondon','Rondón','Rundown (rondón)','Rondon','Plato típico isleño: sopa espesa de leche de coco con pescado, caracol, yuca, plátano y dumplings.','Traditional island dish: a rich coconut-milk stew with fish, conch, cassava, plantain and dumplings.','Tradicionalmente se prepara los fines de semana. Algunos lugares lo hacen por encargo cualquier día: pídelo con anticipación.','Traditionally cooked at weekends. Some places make it to order any day: ask in advance.'],
            ['gastronomia','pescado-frito','Pescado frito con patacón','Fried fish with patacón',null,'Pescado entero frito, acompañado de patacón, arroz con coco y ensalada.','Whole fried fish with patacón, coconut rice and salad.','Pregunta por la pesca del día.','Ask for the catch of the day.'],
            ['excursiones','johnny-cay','Visitar Johnny Cay','Visit Johnny Cay',null,'Cayo frente a la isla, con playa y música; se llega en lancha.','Small cay off the island with a beach and music; reached by boat.','Las salidas dependen del clima y del estado del mar.','Departures depend on weather and sea conditions.'],
            ['destinos','snorkel','Snorkel en aguas cristalinas','Snorkelling',null,'Lugares para ver arrecife y peces de colores.','Spots to see reef and tropical fish.','Respeta el arrecife: no lo pises ni lo toques.','Respect the reef: do not stand on or touch it.'],
            ['transporte','mulita','Recorrer la isla en mulita','Tour the island by golf cart',null,'Alquiler de carrito para darle la vuelta a la isla a tu ritmo.','Golf-cart hire to drive around the island at your own pace.','Lleva tu licencia de conducción.','Bring your driving licence.'],
            ['cultura','cultura-raizal','Música y tradición raizal','Raizal music and heritage','Raizal myuuzik an tradishan','Recorridos y presentaciones sobre la historia, la música y la lengua del pueblo raizal.','Tours and performances about Raizal history, music and language.','Las actividades culturales suelen tener días fijos: confirma antes de ir.','Cultural activities often run on set days: confirm before you go.'],
        ];
        foreach($experiences as [$cat,$slug,$name,$en,$icr,$desc,$descEn,$tip,$tipEn]){
            $c=DB::table('tourism_categories')->where('slug',$cat)->first();
            DB::table('tourism_experiences')->updateOrInsert(['slug'=>$slug],['category_id'=>$c->id,'name'=>$name,'name_en'=>$en,'name_icr'=>$icr,'description'=>$desc,'description_en'=>$descEn,'tip'=>$tip,'tip_en'=>$tipEn,'image'=>$c->image,'updated_at'=>$now,'created_at'=>$now]);
        }
        // título de ficha demo => [días ISO o null, horario, bajo pedido, horas de aviso, experiencias]
        $schedules=[
            'Rondón tradicional (ejemplo)'=>['6,7','12:00 – 16:00',false,null,['rondon']],
            'Rondón por encargo (ejemplo)'=>[null,null,true,24,['rondon']],
            'Pescado frito del día (ejemplo)'=>['2,3,4,5,6,7','11:30 – 21:00',false,null,['pescado-frito']],
            'Excursión a Johnny Cay (ejemplo)'=>[null,'08:30 – 16:00',false,null,['johnny-cay']],
            'Visita a Rocky Cay (ejemplo)'=>[null,'08:00 – 17:00',false,null,['snorkel']],
            'Alquiler de mulita (ejemplo)'=>[null,'08:00 – 18:00',false,null,['mulita']],
            'Recorrido cultural isleño (ejemplo)'=>['4,5,6','15:00 – 18:00',false,null,['cultura-raizal']],
        ];
        foreach($schedules as $title=>[$days,$hours,$onRequest,$notice,$slugs]){
            $s=DB::table('tourism_services')->where('provider_id',$providerId)->where('title',$title)->first();
            if(!$s) continue;
            DB::table('tourism_services')->where('id',$s->id)->update(['available_days'=>$days,'opening_hours'=>$hours,'on_request'=>$onRequest,'notice_hours'=>$notice]);
            foreach($slugs as $slug) DB::table('tourism_experience_service')->insertOrIgnore(['experience_id'=>DB::table('tourism_experiences')->where('slug',$slug)->value('id'),'service_id'=>$s->id]);
        }
    }
}
