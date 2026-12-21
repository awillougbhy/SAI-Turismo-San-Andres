<?php
// SAI Turismo — Almacenamiento local de lugares importados; identifica cada registro por fuente e identificador externo.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  // Tabla de registros normalizados, coordenadas opcionales, URL original y fecha de importación.
  Schema::create('tourism_external_places',function(Blueprint $t){
   $t->id(); $t->string('source',12); $t->string('external_id',80); $t->string('name',255);
   $t->string('category_slug',40)->index(); $t->string('source_category',200)->nullable();
   $t->string('location',255)->default('San Andrés'); $t->decimal('lat',10,7)->nullable(); $t->decimal('lon',10,7)->nullable();
   $t->string('source_url',255); $t->boolean('active')->default(true); $t->timestamp('collected_at'); $t->timestamps();
   $t->unique(['source','external_id']); $t->index(['source','active']);
  });
 }
 public function down():void{Schema::dropIfExists('tourism_external_places');}
};
