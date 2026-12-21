<?php
// SAI Turismo — Añade horarios y contacto a los servicios; crea la guía y su relación muchos a muchos con las fichas.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Guía de experiencias (qué comer / qué hacer) y horarios de cada servicio.
return new class extends Migration {
    public function up(): void {
        Schema::table('tourism_services', function (Blueprint $t) {
            // Días ISO separados por coma (1=lunes … 7=domingo). NULL = todos los días.
            $t->string('available_days', 20)->nullable()->after('available');
            $t->string('opening_hours', 60)->nullable()->after('available_days');
            // Bajo pedido: se prepara/ofrece cualquier día avisando con anticipación.
            $t->boolean('on_request')->default(false)->after('opening_hours');
            $t->unsignedSmallInteger('notice_hours')->nullable()->after('on_request');
            $t->string('contact', 120)->nullable()->after('notice_hours');
        });
        // Define qué hacer o comer, con categoría, descripción, sugerencia y traducciones.
        Schema::create('tourism_experiences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('tourism_categories')->restrictOnDelete();
            $t->string('slug')->unique();
            $t->string('name'); $t->string('name_en')->nullable(); $t->string('name_icr')->nullable();
            $t->text('description'); $t->text('description_en')->nullable(); $t->text('description_icr')->nullable();
            $t->string('tip', 500)->nullable(); $t->string('tip_en', 500)->nullable(); $t->string('tip_icr', 500)->nullable();
            $t->string('image')->nullable();
            $t->timestamps();
        });
        // Tabla puente: una experiencia puede ofrecerse en varias fichas y una ficha cubrir varias experiencias.
        Schema::create('tourism_experience_service', function (Blueprint $t) {
            $t->foreignId('experience_id')->constrained('tourism_experiences')->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('tourism_services')->cascadeOnDelete();
            $t->primary(['experience_id', 'service_id']);
        });
    }

    // Revierte primero la tabla puente para respetar las claves foráneas.
    public function down(): void {
        Schema::dropIfExists('tourism_experience_service');
        Schema::dropIfExists('tourism_experiences');
        Schema::table('tourism_services', fn(Blueprint $t) => $t->dropColumn(['available_days', 'opening_hours', 'on_request', 'notice_hours', 'contact']));
    }
};
