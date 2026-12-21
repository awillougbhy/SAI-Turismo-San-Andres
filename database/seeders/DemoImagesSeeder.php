<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SAI Turismo — Personaliza únicamente las fotos genéricas del catálogo demo.
 * Las imágenes nuevas son ilustraciones, no fotografías verificadas de empresas reales.
 * Puede ejecutarse varias veces; no crea fichas ni cambia sus precios, horarios o estado.
 */
class DemoImagesSeeder extends Seeder
{
    public function run(): void
    {
        // El catálogo inicial pertenece a una cuenta técnica creada por TourismSeeder.
        $providerId = DB::table('users')
            ->where('email', 'catalogo-demo@example.invalid')
            ->value('id');

        if (!$providerId) {
            $this->command?->warn('No se encontró el catálogo de demostración.');
            return;
        }

        // Título exacto de cada ficha: [imagen de categoría original, imagen ilustrativa nueva].
        $images = [
            'Posada caribeña (ejemplo)' => [
                '/images/alojamientos/hotel.webp',
                '/images/demo/posada-caribena.webp',
            ],
            'Apartamento turístico (ejemplo)' => [
                '/images/alojamientos/hotel.webp',
                '/images/demo/apartamento-turistico.webp',
            ],
            'Pescado frito del día (ejemplo)' => [
                '/images/restaurantes/rondon.jpg',
                '/images/demo/pescado-frito.webp',
            ],
            'Rondón por encargo (ejemplo)' => [
                '/images/restaurantes/rondon.jpg',
                '/images/demo/rondon-encargo.webp',
            ],
        ];

        // Comprueba todas las imágenes antes de actualizar; evita enlaces rotos y cambios parciales.
        foreach ($images as [$oldImage, $newImage]) {
            if (!is_file(public_path(ltrim($newImage, '/')))) {
                throw new RuntimeException('Falta el archivo de imagen: ' . $newImage);
            }
        }

        // Solo cambia fichas demo de la cuenta técnica que aún conservan la foto genérica.
        // Los registros de prestadores, fotos personalizadas y demás campos quedan intactos.
        $updated = DB::transaction(function () use ($providerId, $images) {
            $count = 0;

            foreach ($images as $title => [$oldImage, $newImage]) {
                $count += DB::table('tourism_services')
                    ->where('provider_id', $providerId)
                    ->where('demo', true)
                    ->where('title', $title)
                    ->where('image', $oldImage)
                    ->update(['image' => $newImage, 'updated_at' => now()]);
            }

            return $count;
        });

        $this->command?->info("Imágenes de demostración actualizadas: {$updated}.");
    }
}
