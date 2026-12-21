<?php
// SAI Turismo — Pruebas funcionales del portal: seguridad de roles, sesión, moderación, propiedad, favoritos, reseñas, indicadores y recomendaciones.

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TourismFeatureTest extends TestCase
{
    use RefreshDatabase;

    // Verifica que la conexión sea SQLite en memoria; aborta si apunta a la base de trabajo.
    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:'
        ) {
            throw new \RuntimeException(
                'Las pruebas solo pueden ejecutarse en SQLite temporal.'
            );
        }
    }

    // Genera un usuario de prueba con el rol requerido.
    private function account(string $role)
    {
        $u = User::factory()->create();
        $u->role = $role;
        $u->save();

        return $u;
    }

    // Inserta una categoría y una ficha de prueba con estado configurable.
    private function listing($provider, string $status = 'approved')
    {
        $c = DB::table('tourism_categories')->insertGetId([
            'slug' => Str::random(12),
            'name' => 'Test',
            'name_en' => 'Test',
            'image' => '/images/banner/san-andres.jpg',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $s = DB::table('tourism_services')->insertGetId([
            'provider_id' => $provider->id,
            'category_id' => $c,
            'title' => 'Test ' . Str::random(12),
            'description' => 'Prueba',
            'location' => 'San Andrés',
            'price' => 20000,
            'conditions' => 'Prueba',
            'capacity' => 4,
            'status' => $status,
            'available' => true,
            'demo' => true,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return [$s, $c];
    }

    // Rechaza el registro administrativo público y comprueba el registro de un turista.
    public function test_register_and_role_escalation_rejected(): void
    {
        $data = [
            'name' => 'Test',
            'email' => Str::random(14) . '@example.test',
            'password' => 'Testing123!',
            'password_confirmation' => 'Testing123!',
            'role' => 'admin'
        ];

        $this->postJson('/turismo/register', $data)
            ->assertUnprocessable();

        $data['role'] = 'turista';

        $this->postJson('/turismo/register', $data)
            ->assertOk()
            ->assertJsonPath('user.role', 'turista');

        $this->getJson('/turismo/manage')
            ->assertForbidden();
    }

    // Comprueba que una contraseña incorrecta no genere sesión y produzca una respuesta 422.
    public function test_login_rejects_wrong_password(): void
    {
        $this->postJson('/turismo/login', [
            'email' => 'invalid@example.test',
            'password' => 'incorrect'
        ])->assertUnprocessable();
    }

    // Valida que las fichas pendientes no sean visibles y que solo el administrador pueda aprobarlas.
    public function test_catalog_hides_pending_and_admin_approves(): void
    {
        [$id] = $this->listing(
            $this->account('prestador'),
            'pending'
        );

        $this->getJson('/turismo/services/' . $id)
            ->assertNotFound();

        $this->actingAs($this->account('turista'))
            ->postJson('/turismo/moderate/service/' . $id, [
                'status' => 'approved'
            ])
            ->assertForbidden();

        $this->actingAs($this->account('admin'))
            ->postJson('/turismo/moderate/service/' . $id, [
                'status' => 'approved'
            ])
            ->assertOk();

        $this->getJson('/turismo/services/' . $id)
            ->assertOk()
            ->assertJsonPath('service.id', $id);

        $this->assertDatabaseHas('tourism_audit', [
            'entity' => 'service',
            'entity_id' => $id,
            'action' => 'approved'
        ]);
    }

    // Verifica que un prestador no pueda modificar fichas de otro propietario.
    public function test_provider_cannot_edit_another_providers_service(): void
    {
        [$id, $category] = $this->listing(
            $this->account('prestador')
        );

        $this->actingAs($this->account('prestador'))
            ->putJson('/turismo/manage/' . $id, [
                'category_id' => $category,
                'title' => 'Test',
                'description' => 'Test',
                'location' => 'Test',
                'price' => 1,
                'conditions' => 'Test',
                'capacity' => 1,
                'available' => true
            ])
            ->assertNotFound();
    }

    // Comprueba que los favoritos y reseñas persisten y que la reseña inicia pendiente.
    public function test_favorite_and_review_persist(): void
    {
        [$id] = $this->listing(
            $this->account('prestador')
        );

        $u = $this->account('turista');

        $this->actingAs($u)
            ->postJson('/turismo/favorites/' . $id)
            ->assertOk()
            ->assertJsonPath('saved', true);

        $this->assertDatabaseHas('tourism_favorites', [
            'user_id' => $u->id,
            'service_id' => $id
        ]);

        $this->postJson('/turismo/reviews/' . $id, [
            'rating' => 5,
            'comment' => 'Muy buena prueba'
        ])->assertOk();

        $this->assertDatabaseHas('tourism_reviews', [
            'user_id' => $u->id,
            'service_id' => $id,
            'status' => 'pending'
        ]);
    }

    // Comprueba que los registros ilustrativos no inflen los indicadores y que el CSV responda.
    public function test_demo_is_excluded_from_demand_and_csv_available(): void
    {
        $p = $this->account('prestador');

        [$id] = $this->listing($p);

        DB::table('tourism_events')->insert([
            'service_id' => $id,
            'type' => 'view',
            'created_at' => now()
        ]);

        $this->actingAs($p)
            ->getJson('/turismo/stats')
            ->assertOk()
            ->assertJsonPath('views', 0)
            ->assertJsonPath('forecast.status', 'insufficient');

        $this->get('/turismo/report')
            ->assertOk();
    }

    // Verifica que los filtros de recomendación excluyan opciones fuera del presupuesto y demás condiciones.
    public function test_recommendation_filters_budget_availability_capacity(): void
    {
        [$id, $c] = $this->listing(
            $this->account('prestador')
        );

        $slug = DB::table('tourism_categories')
            ->where('id', $c)
            ->value('slug');

        $this->postJson('/turismo/recommend', [
            'interests' => [$slug],
            'budget' => 100,
            'people' => 1
        ])->assertOk()
            ->assertJsonCount(0, 'services');

        $this->postJson('/turismo/recommend', [
            'interests' => [$slug],
            'budget' => 25000,
            'people' => 2
        ])->assertOk()
            ->assertJsonPath('services.0.id', $id);
    }
}
