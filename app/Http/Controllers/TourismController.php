<?php
// SAI Turismo — Capa de aplicación del portal SAI Turismo. Recibe las peticiones HTTP, valida entradas y permisos, coordina las consultas a la base de datos y devuelve respuestas JSON. Los procesos predictivos se delegan a Python.
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash};
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\Process;
use App\Models\User;

// Controlador de las operaciones del catálogo, cuentas, guía, viaje y panel administrativo.
class TourismController extends Controller {
    // Autoriza por rol del usuario autenticado. La interfaz no sustituye esta comprobación del servidor.
    private function role(Request $r,array $roles): void { abort_unless($r->user() && in_array($r->user()->role,$roles,true),403); }
    // Expone únicamente los campos de perfil que necesita el cliente, sin contraseña ni token de sesión.
    private function me(Request $r) { return $r->user()?->only(['id','name','email','role','language','preferences']); }
    // Consulta base compartida de fichas aprobadas; incluye categoría y traducciones para reutilizar el criterio de publicación.
    private function publicServices() {return DB::table('tourism_services as s')->join('tourism_categories as c','s.category_id','=','c.id')->where('s.status','approved')->select('s.*','c.name as category','c.name_en as category_en','c.name_icr as category_icr','c.slug');}
    // ¿Se ofrece el servicio esa fecha? Bajo pedido o sin días definidos = cualquier día.
    private static function offeredOn(object $s, Carbon $d): bool {
        if ($s->on_request || !$s->available_days) return true;
        return in_array((int)$d->isoWeekday(), array_map('intval', explode(',', $s->available_days)), true);
    }
    // Normaliza los días ISO, elimina duplicados y guarda NULL si el servicio se ofrece todos los días.
    private static function daysCsv(?array $days): ?string {
        $days = array_values(array_unique(array_map('intval', $days ?? []))); sort($days);
        return (!$days || count($days) === 7) ? null : implode(',', $days);
    }
    // Obtiene la guía y cuenta las fichas aprobadas vinculadas a cada experiencia.
    private function experiences() {
        return DB::table('tourism_experiences as e')->join('tourism_categories as c','c.id','=','e.category_id')
            ->select('e.*','c.slug as category_slug')
            ->selectSub(fn($q)=>$q->from('tourism_experience_service as es')->join('tourism_services as s','s.id','=','es.service_id')->whereColumn('es.experience_id','e.id')->where('s.status','approved')->selectRaw('count(*)'),'places')
            ->orderBy('c.id')->orderBy('e.name');
    }
    // Entrega la lista pública de experiencias organizada por categoría.
    public function guide() { return $this->experiences()->get(); }
    // Valida las fechas, consulta los servicios asociados y calcula las fechas del viaje que coinciden con el horario.
    public function guideDetail(Request $r, string $slug) {
        $v=$r->validate(['from'=>'nullable|date','to'=>'nullable|date|after_or_equal:from']);
        $exp=$this->experiences()->where('e.slug',$slug)->first() ?? abort(404);
        $from=!empty($v['from'])?Carbon::parse($v['from']):null;
        $to=$from?(!empty($v['to'])?Carbon::parse($v['to']):$from->copy()):null;
        // Limita el cálculo a un rango acotado de días para evitar consultas de duración excesiva.
        abort_if($from && $from->diffInDays($to) > 60, 422, 'El rango del viaje no puede superar 60 días / Trip range cannot exceed 60 days');
        // Calcula las fechas compatibles y prioriza coincidencias, disponibilidad y servicios que no requieren encargo.
        $services=$this->publicServices()->join('tourism_experience_service as es','es.service_id','=','s.id')->where('es.experience_id',$exp->id)->get()
            ->map(function($s)use($from,$to){
                $s->trip_dates=[];
                if($from) for($d=$from->copy();$d->lte($to);$d->addDay()) if(self::offeredOn($s,$d)) $s->trip_dates[]=$d->toDateString();
                return $s;
            })
            ->sortBy(fn($s)=>[$from&&!$s->trip_dates?1:0, $s->available?0:1, $s->on_request?1:0, $s->title])->values();
        return ['experience'=>$exp,'services'=>$services,'from'=>$from?->toDateString(),'to'=>$to?->toDateString()];
    }
    // Resuelve una ficha únicamente si está aprobada; responde 404 cuando no es pública.
    private function published(int $id) { return $this->publicServices()->where('s.id',$id)->first() ?? abort(404); }
    // Estado inicial del cliente: sesión, token CSRF, categorías y experiencias disponibles.
    public function state(Request $r) {return ['user'=>$this->me($r),'token'=>csrf_token(),'categories'=>DB::table('tourism_categories')->orderBy('id')->get(),'experiences'=>DB::table('tourism_experiences')->select('id','category_id','slug','name','name_en','name_icr')->orderBy('name')->get()];}
    // Registra únicamente turistas o prestadores. El rol administrador no puede solicitarse por el formulario público.
    public function register(Request $r) {
        $v=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:190|unique:users,email','password'=>'required|string|min:8|max:128|confirmed','role'=>['required',Rule::in(['turista','prestador'])]]);
        // Guarda el hash de la contraseña y establece una nueva sesión para el usuario registrado.
        $u=new User; $u->name=$v['name']; $u->email=$v['email']; $u->password=Hash::make($v['password']); $u->role=$v['role']; $u->save();
        Auth::login($u); $r->session()->regenerate(); return $this->state($r);
    }
    // Comprueba credenciales, devuelve 422 ante un fallo y regenera el identificador de sesión tras autenticar.
    public function login(Request $r) {
        $v=$r->validate(['email'=>'required|email','password'=>'required|string|max:128']);
        if (!Auth::attempt($v)) return response()->json(['message'=>'Credenciales incorrectas / Incorrect credentials'],422);
        $r->session()->regenerate(); return $this->state($r);
    }
    // Invalida la sesión actual y renueva la protección CSRF.
    public function logout(Request $r) {Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();return $this->state($r);}
    // Valida los campos editables del perfil y migra el código antiguo de idioma al identificador Kriol actual.
    public function profile(Request $r) {
        $v=$r->validate(['name'=>'required|string|max:120','language'=>'required|in:es,en,icr,cr','preferences'=>'nullable|string|max:500']);
        if($v['language']==='cr') $v['language']='icr';
        $u=$r->user(); foreach($v as $k=>$val) $u->$k=$val; $u->save(); return $this->state($r);
    }
    // Aplica filtros opcionales al catálogo aprobado y devuelve hasta 24 fichas por página.
    public function catalog(Request $r) {
        $v=$r->validate(['q'=>'nullable|string|max:100','category'=>'nullable|string|max:60','location'=>'nullable|string|max:100','max'=>'nullable|integer|min:0|max:100000000','min'=>'nullable|integer|min:0|max:100000000','capacity'=>'nullable|integer|min:1|max:1000']);
        $q=$this->publicServices();
        // La búsqueda por texto contempla títulos y descripciones, incluidos títulos en inglés y Kriol.
        if(!empty($v['q'])) $q->where(fn($x)=>$x->where('s.title','like','%'.$v['q'].'%')->orWhere('s.description','like','%'.$v['q'].'%')->orWhere('s.title_en','like','%'.$v['q'].'%')->orWhere('s.title_icr','like','%'.$v['q'].'%'));
        if(!empty($v['category'])) $q->where('c.slug',$v['category']);
        if(!empty($v['location'])) $q->where('s.location','like','%'.$v['location'].'%');
        if(isset($v['max'])) $q->where('s.price','<=',$v['max']);
        if(isset($v['min'])) $q->where('s.price','>=',$v['min']);
        if(isset($v['capacity'])) $q->where('s.capacity','>=',$v['capacity']);
        return $q->orderBy('s.title')->paginate(24);
    }
    // Carga la ficha, experiencias asociadas y reseñas ya moderadas.
    public function detail(Request $r,int $id) {
        $s=$this->published($id);
        // Registra una consulta por servicio y sesión, excluyendo fichas ilustrativas de los indicadores.
        if(!$s->demo && !$r->session()->has("viewed.$id")){ DB::table('tourism_events')->insert(['service_id'=>$id,'type'=>'view','created_at'=>now()]);$r->session()->put("viewed.$id",true);}
        return ['service'=>$s,'experiences'=>DB::table('tourism_experiences as e')->join('tourism_experience_service as es','es.experience_id','=','e.id')->where('es.service_id',$id)->select('e.slug','e.name','e.name_en','e.name_icr')->get(),'reviews'=>DB::table('tourism_reviews as r')->join('users as u','u.id','=','r.user_id')->where('r.service_id',$id)->where('r.status','approved')->select('r.rating','r.comment','u.name','r.created_at')->latest('r.created_at')->get()];
    }
    // Recupera favoritos y actividades del usuario de la sesión sin aceptar un identificador ajeno.
    public function personal(Request $r) {
        $id=$r->user()->id;
        return ['favorites'=>$this->publicServices()->join('tourism_favorites as f','f.service_id','=','s.id')->where('f.user_id',$id)->get(),
        'plans'=>DB::table('tourism_plans as p')->join('tourism_services as s','s.id','=','p.service_id')->where('p.user_id',$id)->select('p.*','s.title','s.title_en','s.title_icr','s.price','s.status')->orderBy('visit_date')->get()];
    }
    // Alterna la presencia de un servicio en favoritos; solo un turista puede ejecutar la operación.
    public function favorite(Request $r,int $id) {
        $this->role($r,['turista']); $this->published($id); $key=['user_id'=>$r->user()->id,'service_id'=>$id];$q=DB::table('tourism_favorites')->where($key);
        if($q->exists()){$q->delete();return ['saved'=>false];}
        DB::table('tourism_favorites')->insertOrIgnore($key+['created_at'=>now(),'updated_at'=>now()]);return ['saved'=>true];
    }
    // Crea o actualiza una valoración de 1 a 5 y la deja pendiente de moderación.
    public function review(Request $r,int $id) {
        $this->role($r,['turista']);$this->published($id);$v=$r->validate(['rating'=>'required|integer|between:1,5','comment'=>'required|string|min:5|max:1000']);
        DB::table('tourism_reviews')->updateOrInsert(['user_id'=>$r->user()->id,'service_id'=>$id],$v+['status'=>'pending','created_at'=>now(),'updated_at'=>now()]);return ['message'=>'Experiencia enviada a moderación / Review submitted for moderation'];
    }
    // Agrega una actividad al itinerario personal si la ficha está disponible y se ofrece el día indicado; no reserva ni confirma capacidad.
    public function plan(Request $r,int $id) {
        $this->role($r,['turista']);$s=$this->published($id);abort_unless($s->available,422,'Servicio no disponible');
        $v=$r->validate(['visit_date'=>'required|date|after_or_equal:today','notes'=>'nullable|string|max:500']);
        abort_unless(self::offeredOn($s,Carbon::parse($v['visit_date'])),422,'Este servicio no se ofrece ese día de la semana / Not offered on that weekday');
        DB::table('tourism_plans')->insert($v+['user_id'=>$r->user()->id,'service_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);return ['message'=>'Actividad añadida al itinerario / Added to itinerary'];
    }
    // Elimina una actividad solo si pertenece al turista autenticado.
    public function removePlan(Request $r,int $id) {
        $this->role($r,['turista']);abort_unless(DB::table('tourism_plans')->where('id',$id)->where('user_id',$r->user()->id)->delete(),404);return ['ok'=>true];
    }
    // Devuelve fichas para gestión; los prestadores ven las propias y el administrador recibe también las reseñas.
    public function manage(Request $r) {
        $this->role($r,['prestador','admin']);$q=DB::table('tourism_services as s')->join('tourism_categories as c','c.id','=','s.category_id')->join('users as u','u.id','=','s.provider_id')->select('s.*','c.name as category','u.name as provider');
        if($r->user()->role==='prestador')$q->where('s.provider_id',$r->user()->id);
        // Añade a cada ficha el conjunto de experiencias relacionadas para hidratar los formularios de edición.
        $services=$q->latest('s.updated_at')->get();$links=DB::table('tourism_experience_service')->whereIn('service_id',$services->pluck('id'))->get()->groupBy('service_id');
        $services->each(fn($s)=>$s->experiences=($links[$s->id]??collect())->pluck('experience_id')->all());
        return ['services'=>$services,'reviews'=>$r->user()->role==='admin'?DB::table('tourism_reviews as r')->join('tourism_services as s','s.id','=','r.service_id')->select('r.*','s.title')->latest('r.updated_at')->get():[]];
    }
    // Valida los campos, horarios, idiomas, imagen y experiencias de una ficha nueva o existente.
    public function saveService(Request $r,?int $id=null) {
        $this->role($r,['prestador']);$v=$r->validate(['category_id'=>'required|exists:tourism_categories,id','title'=>'required|string|max:150','title_en'=>'nullable|string|max:150','title_icr'=>'nullable|string|max:150','description'=>'required|string|max:3000','description_en'=>'nullable|string|max:3000','description_icr'=>'nullable|string|max:3000','location'=>'required|string|max:150','price'=>'required|integer|min:0|max:100000000','conditions'=>'required|string|max:500','capacity'=>'required|integer|min:1|max:1000','available'=>'required|boolean','available_days'=>'nullable|array','available_days.*'=>'integer|between:1,7','opening_hours'=>'nullable|string|max:60','on_request'=>'nullable|boolean','notice_hours'=>'nullable|integer|min:0|max:720','contact'=>'nullable|string|max:120','experiences'=>'nullable|array|max:10','experiences.*'=>'integer|exists:tourism_experiences,id','photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096']);
        // Impide editar un servicio de otro prestador mediante la comprobación de propietario.
        $old=$id?DB::table('tourism_services')->where('id',$id)->where('provider_id',$r->user()->id)->first():null;
        if($id&&!$old)abort(404);
        // Separa relaciones e imagen de los campos de la ficha y normaliza horario y plazo para pedidos.
        $experiences=$v['experiences']??[];unset($v['photo'],$v['experiences']);$v['available_days']=self::daysCsv($v['available_days']??null);$v['on_request']=(bool)($v['on_request']??false);if(!$v['on_request'])$v['notice_hours']=null;$v['image']=$old?->image ?:DB::table('tourism_categories')->where('id',$v['category_id'])->value('image');
        // Genera un nombre aleatorio para la imagen validada y la coloca en el directorio público de fichas.
        if($r->hasFile('photo')) { $file=$r->file('photo'); $name=bin2hex(random_bytes(16)).'.'.$file->extension(); $file->move(public_path('images/services'),$name);$v['image']='/images/services/'.$name; }
        // Todas las altas y ediciones quedan pendientes de nueva aprobación.
        $v+=['status'=>'pending','provider_id'=>$r->user()->id,'updated_at'=>now()];
        // Persiste la ficha y sustituye sus asociaciones con experiencias en una misma transacción.
        DB::transaction(function()use(&$id,$v,$experiences){
            if($id)DB::table('tourism_services')->where('id',$id)->update($v);else $id=DB::table('tourism_services')->insertGetId($v+['created_at'=>now()]);
            DB::table('tourism_experience_service')->where('service_id',$id)->delete();
            DB::table('tourism_experience_service')->insert(array_map(fn($e)=>['experience_id'=>$e,'service_id'=>$id],array_unique($experiences)));
        });
        return ['id'=>$id,'message'=>'Ficha guardada; pendiente de aprobación / Saved; awaiting approval'];
    }
    // Administración de la guía de experiencias (solo admin)
    // Lista experiencias y sus fichas relacionadas; restringido al administrador.
    public function guideAdmin(Request $r) {
        $this->role($r,['admin']);
        $exps=DB::table('tourism_experiences')->orderBy('category_id')->orderBy('name')->get();
        $links=DB::table('tourism_experience_service')->get()->groupBy('experience_id');
        $exps->each(fn($e)=>$e->services=($links[$e->id]??collect())->pluck('service_id')->all());
        return $exps;
    }
    // Crea o modifica una experiencia de la guía con identificador URL único, textos y vínculos a servicios.
    public function saveExperience(Request $r,?int $id=null) {
        $this->role($r,['admin']);
        $old=$id?DB::table('tourism_experiences')->where('id',$id)->first():null;
        if($id&&!$old)abort(404);
        $text=fn($max,$req=false)=>($req?'required':'nullable').'|string|max:'.$max;
        $v=$r->validate(['category_id'=>'required|exists:tourism_categories,id','slug'=>['required','string','max:60','regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',Rule::unique('tourism_experiences','slug')->ignore($id)],
            'name'=>$text(120,true),'name_en'=>$text(120),'name_icr'=>$text(120),'description'=>$text(2000,true),'description_en'=>$text(2000),'description_icr'=>$text(2000),
            'tip'=>$text(500),'tip_en'=>$text(500),'tip_icr'=>$text(500),'services'=>'nullable|array|max:200','services.*'=>'integer|exists:tourism_services,id','photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096']);
        // Elimina identificadores repetidos de los servicios y separa los datos auxiliares del registro principal.
        $services=array_unique(array_map('intval',$v['services']??[]));unset($v['services'],$v['photo']);
        $v['image']=$old?->image ?: DB::table('tourism_categories')->where('id',$v['category_id'])->value('image');
        if($r->hasFile('photo')){$file=$r->file('photo');$name=bin2hex(random_bytes(16)).'.'.$file->extension();$file->move(public_path('images/experiences'),$name);$v['image']='/images/experiences/'.$name;}
        $v['updated_at']=now();
        // Actualiza la relación muchos a muchos y registra la acción en auditoría.
        DB::transaction(function()use(&$id,$v,$services,$r){
            if($id)DB::table('tourism_experiences')->where('id',$id)->update($v);else $id=DB::table('tourism_experiences')->insertGetId($v+['created_at'=>now()]);
            DB::table('tourism_experience_service')->where('experience_id',$id)->delete();
            DB::table('tourism_experience_service')->insert(array_map(fn($s)=>['experience_id'=>$id,'service_id'=>$s],$services));
            DB::table('tourism_audit')->insert(['actor_id'=>$r->user()->id,'entity'=>'experience','entity_id'=>$id,'action'=>'saved','created_at'=>now()]);
        });
        return ['id'=>$id,'message'=>'Experiencia guardada / Experience saved'];
    }
    // Elimina la experiencia, no la ficha turística, y deja registro de auditoría.
    public function deleteExperience(Request $r,int $id) {
        $this->role($r,['admin']);
        DB::transaction(function()use($r,$id){
            abort_unless(DB::table('tourism_experiences')->where('id',$id)->delete(),404);
            DB::table('tourism_audit')->insert(['actor_id'=>$r->user()->id,'entity'=>'experience','entity_id'=>$id,'action'=>'deleted','created_at'=>now()]);
        });
        return ['ok'=>true,'message'=>'Experiencia eliminada / Experience deleted'];
    }
    // Permite al administrador aprobar, rechazar o suspender fichas y reseñas; el estado y la auditoría se guardan juntos.
    public function moderate(Request $r,string $entity,int $id) {
        $this->role($r,['admin']);abort_unless(in_array($entity,['service','review']),404);
        $v=$r->validate(['status'=>'required|in:approved,rejected,suspended','reason'=>'nullable|string|max:500']);
        DB::transaction(function()use($r,$entity,$id,$v){$table=$entity==='service'?'tourism_services':'tourism_reviews';abort_unless(DB::table($table)->where('id',$id)->exists(),404);DB::table($table)->where('id',$id)->update(['status'=>$v['status'],'updated_at'=>now()]);DB::table('tourism_audit')->insert(['actor_id'=>$r->user()->id,'entity'=>$entity,'entity_id'=>$id,'action'=>$v['status'],'reason'=>$v['reason']??null,'created_at'=>now()]);});
        return ['ok'=>true];
    }
    // Ejecuta el intérprete del entorno virtual con JSON por entrada estándar y un tiempo máximo de 15 segundos. Si falla, devuelve NULL.
    private function python(array $payload): ?array {
        $bin=base_path(PHP_OS_FAMILY==='Windows'?'.venv/Scripts/python.exe':'.venv/bin/python');
        if(!is_file($bin))return null;
        try{$p=new Process([$bin,base_path('ml/tourism.py')],base_path(),null,json_encode($payload,JSON_THROW_ON_ERROR),15);$p->mustRun();return json_decode($p->getOutput(),true,512,JSON_THROW_ON_ERROR);}catch(\Throwable $e){report($e);return null;}
    }
    // Combina filtros de categoría, precio, disponibilidad y capacidad con la clasificación por similitud de coseno.
    public function recommend(Request $r) {
        $v=$r->validate(['interests'=>'required|array|min:1|max:6','interests.*'=>'string|exists:tourism_categories,slug','budget'=>'required|integer|min:0|max:100000000','people'=>'required|integer|min:1|max:1000']);
        $rows=$this->publicServices()->where('s.available',true)->where('s.price','<=',$v['budget'])->where('s.capacity','>=',$v['people'])->whereIn('c.slug',$v['interests'])->get();
        if($rows->isEmpty())return ['services'=>[],'method'=>'no_matches'];
        // Envía solo las características requeridas al modelo. Si no se obtiene clasificación, se ordena por precio.
        $ml=$this->python(['mode'=>'recommend','items'=>$rows->map(fn($s)=>['id'=>$s->id,'category'=>$s->slug,'price'=>$s->price])->all(),'interests'=>$v['interests'],'budget'=>$v['budget']]);
        if($ml && isset($ml['ranked'])){$rank=collect($ml['ranked'])->keyBy('id');$rows=$rows->sortBy(fn($s)=>$rank[$s->id]['rank']??999)->map(function($s)use($rank){$s->score=$rank[$s->id]['score']??null;return $s;});}
        else $rows=$rows->sortBy('price');
        return ['services'=>$rows->values()->take(12),'method'=>$ml?'sklearn_cosine':'filters_price'];
    }
    // Define el rango de fechas y alcance de los indicadores; restringe por prestador y excluye datos de demostración.
    private function statsQuery(Request $r) {
        $this->role($r,['admin','prestador']);$v=$r->validate(['from'=>'nullable|date','to'=>'nullable|date','service_id'=>'nullable|integer|exists:tourism_services,id']);
        $from=$v['from']??now()->subDays(89)->toDateString();$to=$v['to']??now()->toDateString();abort_if($from>$to,422,'Rango inválido');
        $q=DB::table('tourism_services as s')->where('s.demo',false);if($r->user()->role==='prestador')$q->where('s.provider_id',$r->user()->id);if(isset($v['service_id']))$q->where('s.id',$v['service_id']);
        return [$q,$from,$to];
    }
    // Cuenta señales de interés (consultas, favoritos y reseñas). Solo intenta proyectar si hay 14 días observados o más.
    public function stats(Request $r) {
        [$q,$from,$to]=$this->statsQuery($r);$ids=(clone $q)->pluck('s.id');
        // Agrupa visitas por fecha, no por reservas ni ventas efectivas.
        $daily=DB::table('tourism_events')->whereIn('service_id',$ids)->where('type','view')->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->orderBy('day')->get();
        $forecast=$daily->count()>=14?$this->python(['mode'=>'forecast','series'=>$daily->all()]):null;
        return ['services'=>$ids->count(),'views'=>$daily->sum('total'),'favorites'=>DB::table('tourism_favorites')->whereIn('service_id',$ids)->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to)->count(),'reviews'=>DB::table('tourism_reviews')->whereIn('service_id',$ids)->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to)->count(),'daily'=>$daily,'forecast'=>$forecast??['status'=>'insufficient','message'=>'No hay registros suficientes (14 días con observaciones) o Python no está disponible. Se estiman consultas, no reservas.']];
    }
    // Descarga un CSV de fecha y consultas usando el mismo alcance autorizado del panel de indicadores.
    public function report(Request $r) {
        $data=$this->stats($r);return response()->streamDownload(function()use($data){$f=fopen('php://output','w');fputcsv($f,['fecha','consultas'],',','"','');foreach($data['daily'] as $row)fputcsv($f,[$row->day,$row->total],',','"','');fclose($f);},'consultas-turismo.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
