<?php
// SAI Turismo — Esquema relacional turístico: amplía usuarios y crea catálogo, favoritos, valoraciones, planes, eventos y auditoría.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Amplía la tabla de autenticación con rol, idioma y preferencias del viajero.
        Schema::table('users', function(Blueprint $t) {
            $t->string('role',20)->default('turista');
            $t->string('language',5)->default('es');
            $t->text('preferences')->nullable();
        });
        // Categorías del catálogo con identificador URL y nombres localizados.
        Schema::create('tourism_categories', function(Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('name'); $t->string('name_en'); $t->string('image'); $t->timestamps();
        });
        // Ficha de prestador, categoría, precio, capacidad, disponibilidad, aprobación y marca de demostración.
        Schema::create('tourism_services', function(Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained('tourism_categories')->restrictOnDelete();
            $t->foreignId('provider_id')->constrained('users')->restrictOnDelete();
            $t->string('title'); $t->string('title_en')->nullable(); $t->text('description'); $t->text('description_en')->nullable();
            $t->string('location'); $t->unsignedInteger('price'); $t->string('conditions',500);
            $t->string('image')->nullable(); $t->unsignedInteger('capacity')->default(1);
            $t->boolean('available')->default(true); $t->string('status',20)->default('pending');
            $t->boolean('demo')->default(false); $t->timestamps();
        });
        // Vínculo entre usuario y servicio que impide guardar dos veces el mismo favorito.
        Schema::create('tourism_favorites', function(Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('tourism_services')->cascadeOnDelete();
            $t->primary(['user_id','service_id']); $t->timestamps();
        });
        // Valoraciones por usuario y servicio, sujetas a moderación.
        Schema::create('tourism_reviews', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('tourism_services')->cascadeOnDelete();
            $t->unsignedTinyInteger('rating'); $t->text('comment'); $t->string('status',20)->default('pending');
            $t->unique(['user_id','service_id']); $t->timestamps();
        });
        // Actividades del itinerario con fecha y notas; no constituyen reservas.
        Schema::create('tourism_plans', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('tourism_services')->cascadeOnDelete();
            $t->date('visit_date'); $t->string('notes',500)->nullable(); $t->timestamps();
        });
        // Señales de consulta utilizadas para calcular indicadores de interés.
        Schema::create('tourism_events', function(Blueprint $t) {
            $t->id(); $t->foreignId('service_id')->constrained('tourism_services')->cascadeOnDelete();
            $t->string('type',25); $t->timestamp('created_at'); $t->index(['service_id','created_at']);
        });
        // Historial de acciones administrativas con actor, objeto y motivo.
        Schema::create('tourism_audit', function(Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('entity',30); $t->unsignedBigInteger('entity_id'); $t->string('action',30);
            $t->string('reason',500)->nullable(); $t->timestamp('created_at');
        });
    }
    // Revierte el esquema en orden inverso y retira las columnas agregadas a usuarios.
    public function down(): void {
        foreach(['tourism_audit','tourism_events','tourism_plans','tourism_reviews','tourism_favorites','tourism_services','tourism_categories'] as $table) Schema::dropIfExists($table);
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['role','language','preferences']));
    }
};
