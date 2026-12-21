<?php
// SAI Turismo — Agrega campos traducibles al Kriol y normaliza el código de idioma de cuentas preexistentes.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

// Kriol sanandresano (ISO 639-3: icr). Nombres de categoría en borrador, pendientes de validación raizal.
return new class extends Migration {
    private array $categories = [
        'alojamientos'=>'Weh fi Stie','gastronomia'=>'Fuud','excursiones'=>'Ekskorshan',
        'transporte'=>'Transpuot','destinos'=>'Pleis fi Vizit','cultura'=>'Raizal Kolcha',
    ];

    // Agrega columnas opcionales para conservar un respaldo al español cuando no haya traducción.
    public function up(): void {
        Schema::table('tourism_categories', fn(Blueprint $t) => $t->string('name_icr')->nullable()->after('name_en'));
        Schema::table('tourism_services', function (Blueprint $t) {
            $t->string('title_icr')->nullable()->after('title_en');
            $t->text('description_icr')->nullable()->after('description_en');
        });
        foreach ($this->categories as $slug => $name) DB::table('tourism_categories')->where('slug', $slug)->update(['name_icr' => $name]);
        DB::table('users')->where('language', 'cr')->update(['language' => 'icr']);
    }

    // Restaura el esquema anterior y la codificación histórica del idioma.
    public function down(): void {
        DB::table('users')->where('language', 'icr')->update(['language' => 'cr']);
        Schema::table('tourism_services', fn(Blueprint $t) => $t->dropColumn(['title_icr', 'description_icr']));
        Schema::table('tourism_categories', fn(Blueprint $t) => $t->dropColumn('name_icr'));
    }
};
