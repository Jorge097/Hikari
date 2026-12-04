<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Scent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Colección navideña 2026. Idempotente: se puede correr en producción sin duplicar.
// php artisan db:seed --class=NutcrackerCollectionSeeder
class NutcrackerCollectionSeeder extends Seeder
{
    public const CATEGORY = 'Nutcracker Collection';

    public const SCENTS = [
        'Manzana Canela', 'Canela', 'Cherry Blossom', 'Lavanda Ambar', 'Vino Tinto',
        'Palo Santo', 'Orange Cinnamon', 'Matcha', 'Marihuana',
    ];

    public function run(): void
    {
        $category = Category::firstOrCreate(
            ['slug' => self::CATEGORY],
            ['name' => self::CATEGORY, 'description' => 'Colección navideña inspirada en El Cascanueces.', 'is_active' => true, 'sort' => 0],
        );

        $scentIds = collect(self::SCENTS)
            ->map(fn (string $name) => Scent::firstOrCreate(['name' => $name], ['is_active' => true])->id)
            ->all();

        foreach (self::products() as $sort => $data) {
            $product = Product::firstOrNew(['slug' => $data['slug']]);

            // Si ya existe, no pisa lo que Charlotte haya editado en el panel
            if ($product->exists) {
                continue;
            }

            $product->fill([
                'category_id' => $category->id,
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'size' => $data['size'],
                // Colores van al catálogo; otra opción (Etiqueta) se queda en el producto
                'option_label' => $data['option_label'] ?? null,
                'option_values' => isset($data['option_label']) ? $data['options'] : null,
                'image' => $this->image($data['image']),
                'is_seasonal' => true,
                'is_active' => true,
                'sort' => $sort + 1,
            ])->save();

            $product->scents()->sync($scentIds);

            if (! isset($data['option_label']) && isset($data['options'])) {
                $product->colors()->sync(collect($data['options'])
                    ->map(fn (string $name) => Color::firstOrCreate(['name' => $name], ['is_active' => true])->id));
            }
        }
    }

    // Copia la foto al disco público si no está
    private function image(string $file): ?string
    {
        $source = database_path("seeders/images/nutcracker/{$file}.webp");
        $target = "products/nutcracker/{$file}.webp";

        if (! is_file($source)) {
            return null;
        }

        if (! Storage::disk('public')->exists($target)) {
            Storage::disk('public')->put($target, file_get_contents($source));
        }

        return $target;
    }

    /** @return list<array<string, mixed>> */
    public static function products(): array
    {
        $grande = 'Vela grande de la Nutcracker Collection.';
        $chica = 'Vela chica de la Nutcracker Collection, ideal para regalo o decoración.';

        return [
            ['slug' => 'nutcracker-pino-grande', 'name' => 'Pino Grande', 'price' => 380, 'size' => '14.7 × 22 cm', 'image' => 'pino-grande', 'options' => ['Blanco', 'Rosa', 'Verde'], 'description' => "{$grande} Pino de capas suaves que llena la mesa de Navidad."],
            ['slug' => 'nutcracker-pino-mediano', 'name' => 'Pino Mediano', 'price' => 220, 'size' => '11 × 15 cm', 'image' => 'pino-mediano', 'options' => ['Blanco', 'Verde', 'Terracota'], 'description' => "{$grande} Pino de tamaño mediano para centro de mesa."],
            ['slug' => 'nutcracker-pino-chico', 'name' => 'Pino Chico', 'price' => 85, 'size' => '4.8 × 10 cm', 'image' => 'pino-chico', 'options' => ['Crema', 'Terracota', 'Verde'], 'description' => "{$grande} Pino pequeño, perfecto para combinar en grupo."],
            ['slug' => 'nutcracker-pino-town', 'name' => 'Pino Town', 'price' => 260, 'size' => '9 × 22 cm', 'image' => 'pino-town', 'options' => ['Café', 'Verde', 'Blanco'], 'description' => "{$grande} Pino alto con textura de ramas."],
            ['slug' => 'nutcracker-town-houses', 'name' => '3 Town Houses', 'price' => 440, 'size' => 'G 6.5 × 9.5 · M 5.5 × 9.5 · Ch 5.5 × 9 cm', 'image' => 'town-houses', 'options' => ['Azul', 'Verde', 'Crema', 'Café', 'Rojo'], 'description' => "{$grande} Set de 3 casitas navideñas (grande, mediana y chica)."],
            ['slug' => 'nutcracker-pino-pom', 'name' => 'Pino Pom', 'price' => 100, 'size' => '5 × 11.2 cm', 'image' => 'pino-pom', 'options' => ['Verde', 'Blanco', 'Rosa'], 'description' => "{$grande} Pino con pompones."],
            ['slug' => 'nutcracker-esfera-lineas-finas', 'name' => 'Esfera Líneas Finas', 'price' => 220, 'size' => '8.5 × 8 cm', 'image' => 'esfera-lineas-finas', 'options' => ['Rosa claro', 'Blanco', 'Terracota'], 'description' => "{$grande} Esfera navideña con líneas finas."],
            ['slug' => 'nutcracker-esfera-lineas-gruesas', 'name' => 'Esfera Líneas Gruesas', 'price' => 220, 'size' => '8.5 × 8 cm', 'image' => 'esfera-lineas-gruesas', 'options' => ['Terracota', 'Crema', 'Blanco'], 'description' => "{$grande} Esfera navideña con líneas gruesas."],
            ['slug' => 'nutcracker-esfera-puntos-dorados', 'name' => 'Esfera Puntos Dorados', 'price' => 220, 'size' => '8.5 × 8 cm', 'image' => 'esfera-puntos-dorados', 'options' => ['Blanco', 'Crema', 'Terracota'], 'description' => "{$grande} Esfera navideña con puntos dorados."],
            ['slug' => 'nutcracker-el-cascanueces', 'name' => 'El Cascanueces', 'price' => 198, 'size' => '5.5 × 17.5 × 5.5 cm', 'image' => 'el-cascanueces', 'options' => ['Terracota', 'Rosa', 'Blanco', 'Olivo', 'Verde'], 'description' => "{$grande} El soldado cascanueces, protagonista de la colección."],
            ['slug' => 'nutcracker-el-joven-cascanueces', 'name' => 'El Joven Cascanueces', 'price' => 198, 'size' => '5.5 × 17.5 × 5.5 cm', 'image' => 'el-joven-cascanueces', 'options' => ['Rosa', 'Terracota', 'Blanco', 'Rojo'], 'description' => "{$grande} La versión joven del cascanueces."],
            ['slug' => 'nutcracker-pino-candelabro', 'name' => 'Pino Candelabro', 'price' => 118, 'size' => '4 × 18 cm', 'image' => 'pino-candelabro', 'options' => ['Azul', 'Verde', 'Crema'], 'description' => 'Vela mediana para candelabro con forma de pino.'],
            ['slug' => 'nutcracker-vela-larga-espiral', 'name' => 'Vela Larga Espiral', 'price' => 98, 'size' => '2.2 × 30 cm', 'image' => 'vela-larga-espiral', 'options' => ['Vino', 'Blanco', 'Verde'], 'description' => 'Vela mediana en espiral, ideal para corona de Adviento o candelabro.'],
            ['slug' => 'nutcracker-kit-corona-adviento', 'name' => 'Kit Corona de Adviento (5 pzs)', 'price' => 450, 'size' => '2.2 × 30 cm c/u', 'image' => 'vela-larga-espiral', 'description' => 'Kit de 5 velas espiral para tu corona de Adviento: 3 moradas, 1 rosa y 1 blanca.'],
            ['slug' => 'nutcracker-reno-cometa', 'name' => 'Reno Cometa', 'price' => 85, 'size' => '8 × 10 cm', 'image' => 'reno-cometa', 'options' => ['Café', 'Camel', 'Gris', 'Marfil'], 'description' => $chica],
            ['slug' => 'nutcracker-caballo-mecedora', 'name' => 'Caballo Mecedora', 'price' => 98, 'size' => '8 × 10 cm', 'image' => 'caballo-mecedora', 'options' => ['Azul', 'Verde', 'Crema'], 'description' => $chica],
            ['slug' => 'nutcracker-reno-rodolfo', 'name' => 'Reno Rodolfo', 'price' => 70, 'size' => '4 × 5.5 cm', 'image' => 'reno-rodolfo', 'options' => ['Vino', 'Blanco', 'Crema'], 'description' => $chica],
            ['slug' => 'nutcracker-copo-de-nieve', 'name' => 'Copo de Nieve', 'price' => 75, 'size' => '5.6 × 2.5 × 3 cm', 'image' => 'copo-de-nieve', 'options' => ['Azul claro', 'Blanco', 'Terracota'], 'description' => $chica],
            ['slug' => 'nutcracker-jengi', 'name' => 'Jengi', 'price' => 80, 'size' => '5.5 × 7 × 3 cm', 'image' => 'jengi', 'options' => ['Camel', 'Verde', 'Blanco'], 'description' => $chica],
            ['slug' => 'nutcracker-pino-holiday', 'name' => 'Pino Holiday', 'price' => 80, 'size' => '6.5 × 9 × 3 cm', 'image' => 'pino-holiday', 'options' => ['Vino', 'Blanco', 'Verde'], 'description' => $chica],
            ['slug' => 'nutcracker-vela-cera-de-soya', 'name' => 'Vela de Cera de Soya 400 g', 'price' => 398, 'size' => '400 g', 'image' => 'vela-cera-de-soya', 'option_label' => 'Etiqueta', 'options' => ['Diseño 1', 'Diseño 2', 'Diseño 3', 'Diseño 4'], 'description' => 'Vela de cera de soya de 400 g con más de 180 horas de duración.'],
        ];
    }
}
