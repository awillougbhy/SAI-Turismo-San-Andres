<?php
// SAI Turismo — Pruebas de guía turística: fechas compatibles, reglas de itinerario, permisos de administración y guardado de horarios.

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

// Guía de experiencias, horarios por día y administración de la guía.
class GuideFeatureTest extends TestCase
{
    use RefreshDatabase;

    // Exige SQLite en memoria antes de refrescar la base para evitar cambios en la base real.
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Las pruebas solo pueden ejecutarse en SQLite temporal.');
        }
    }

    // Crea un usuario de prueba con rol determinado.
    private function account(string $role): User
    {
        $u = User::factory()->create();
        $u->role = $role;
        $u->save();
        return $u;
    }

    // Inserta una categoría aislada para los escenarios de guía.
    private function category(): int
    {
        return DB::table('tourism_categories')->insertGetId(['slug' => 'gastronomia', 'name' => 'Gastronomía', 'name_en' => 'Food', 'image' => '/x.jpg', 'created_at' => now(), 'updated_at' => now()]);
    }

    // Inserta una ficha de prueba con posibilidad de reemplazar campos concretos.
    private function service(int $cat, int $provider, array $extra = []): int
    {
        return DB::table('tourism_services')->insertGetId($extra + ['category_id' => $cat, 'provider_id' => $provider, 'title' => 'Sitio', 'description' => 'd', 'location' => 'San Andrés', 'price' => 1000, 'conditions' => 'c', 'capacity' => 4, 'available' => true, 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
    }

    // Compara fichas de fin de semana con fichas bajo pedido dentro y fuera del intervalo.
    public function test_guide_shows_trip_dates_by_weekday_and_on_request(): void
    {
        $cat = $this->category();
        $prov = $this->account('prestador');
        $weekend = $this->service($cat, $prov->id, ['title' => 'Fin de semana', 'available_days' => '6,7']);
        $order = $this->service($cat, $prov->id, ['title' => 'Por encargo', 'on_request' => true, 'notice_hours' => 24]);
        $exp = DB::table('tourism_experiences')->insertGetId(['category_id' => $cat, 'slug' => 'rondon', 'name' => 'Rondón', 'description' => 'Sopa', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tourism_experience_service')->insert([['experience_id' => $exp, 'service_id' => $weekend], ['experience_id' => $exp, 'service_id' => $order]]);

        // 2027-01-07 es jueves; 9 y 10 son sábado y domingo
        $r = $this->getJson('/turismo/guide/rondon?from=2027-01-07&to=2027-01-10')->assertOk();
        $byTitle = collect($r->json('services'))->keyBy('title');
        $this->assertSame(['2027-01-09', '2027-01-10'], $byTitle['Fin de semana']['trip_dates']);
        $this->assertCount(4, $byTitle['Por encargo']['trip_dates']);

        // Entre semana: el de fin de semana no coincide y queda al final
        $r = $this->getJson('/turismo/guide/rondon?from=2027-01-11&to=2027-01-12')->assertOk();
        $this->assertSame('Por encargo', $r->json('services.0.title'));
        $this->assertSame([], $r->json('services.1.trip_dates'));

        $this->getJson('/turismo/guide')->assertOk()->assertJsonPath('0.places', 2);
    }

    // Rechaza fechas en las que el servicio no se ofrece.
    public function test_plan_rejects_weekday_not_offered(): void
    {
        $cat = $this->category();
        $s = $this->service($cat, $this->account('prestador')->id, ['available_days' => '6,7']);
        $tourist = $this->account('turista');
        $monday = now()->next('Monday')->toDateString();
        $saturday = now()->next('Saturday')->toDateString();
        $this->actingAs($tourist)->postJson("/turismo/plans/$s", ['visit_date' => $monday])->assertStatus(422);
        $this->actingAs($tourist)->postJson("/turismo/plans/$s", ['visit_date' => $saturday])->assertOk();
    }

    // Verifica autorización, creación, edición y eliminación de experiencias.
    public function test_admin_manages_experiences_and_others_cannot(): void
    {
        $cat = $this->category();
        $s = $this->service($cat, $this->account('prestador')->id);
        $admin = $this->account('admin');
        $payload = ['category_id' => $cat, 'slug' => 'pan-de-coco', 'name' => 'Pan de coco', 'description' => 'Pan dulce isleño', 'tip_icr' => 'Kriol tip', 'services' => [$s]];

        $this->actingAs($this->account('turista'))->postJson('/turismo/guide-admin', $payload)->assertForbidden();
        $this->actingAs($this->account('prestador'))->getJson('/turismo/guide-admin')->assertForbidden();

        $id = $this->actingAs($admin)->postJson('/turismo/guide-admin', $payload)->assertOk()->json('id');
        $this->assertDatabaseHas('tourism_experience_service', ['experience_id' => $id, 'service_id' => $s]);
        $this->assertDatabaseHas('tourism_audit', ['entity' => 'experience', 'entity_id' => $id, 'action' => 'saved']);

        $this->actingAs($admin)->postJson('/turismo/guide-admin', $payload)->assertStatus(422); // slug repetido
        $this->actingAs($admin)->putJson("/turismo/guide-admin/$id", ['services' => []] + $payload)->assertOk();
        $this->assertDatabaseMissing('tourism_experience_service', ['experience_id' => $id]);
        $this->actingAs($admin)->getJson('/turismo/guide-admin')->assertOk()->assertJsonPath('0.slug', 'pan-de-coco');

        $this->actingAs($admin)->deleteJson("/turismo/guide-admin/$id")->assertOk();
        $this->assertDatabaseMissing('tourism_experiences', ['id' => $id]);
        $this->assertDatabaseHas('tourism_services', ['id' => $s]);
    }

    // Comprueba la persistencia de horarios y asociaciones realizadas por el prestador.
    public function test_provider_saves_schedule_and_experiences(): void
    {
        $cat = $this->category();
        $exp = DB::table('tourism_experiences')->insertGetId(['category_id' => $cat, 'slug' => 'rondon', 'name' => 'Rondón', 'description' => 'Sopa', 'created_at' => now(), 'updated_at' => now()]);
        $prov = $this->account('prestador');
        $id = $this->actingAs($prov)->postJson('/turismo/manage', ['category_id' => $cat, 'title' => 'Mi rondón', 'description' => 'd', 'location' => 'SA', 'price' => 1, 'conditions' => 'c', 'capacity' => 2, 'available' => true,
            'available_days' => [7, 6], 'opening_hours' => '12-16', 'on_request' => false, 'experiences' => [$exp]])->assertOk()->json('id');
        $this->assertDatabaseHas('tourism_services', ['id' => $id, 'available_days' => '6,7', 'on_request' => false]);
        $this->assertDatabaseHas('tourism_experience_service', ['experience_id' => $exp, 'service_id' => $id]);
    }
}
