<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('color_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('color_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['color_id', 'product_id']);
        });

        // Qué se eligió (Color, Etiqueta) para mostrarlo en pedidos y correos
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('option_label', 40)->nullable()->after('option');
        });

        // La "Opción a elegir" que era color pasa al catálogo
        $now = now();
        $products = DB::table('products')->whereNotNull('option_label')->get(['id', 'option_label', 'option_values']);

        foreach ($products as $product) {
            if (mb_strtolower(trim($product->option_label)) !== 'color') {
                continue;
            }

            foreach ((array) json_decode((string) $product->option_values, true) as $name) {
                $name = trim((string) $name);

                if ($name === '') {
                    continue;
                }

                $colorId = DB::table('colors')->where('name', $name)->value('id')
                    ?? DB::table('colors')->insertGetId(['name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);

                DB::table('color_product')->insertOrIgnore(['color_id' => $colorId, 'product_id' => $product->id, 'created_at' => $now, 'updated_at' => $now]);
            }

            DB::table('products')->where('id', $product->id)->update(['option_label' => null, 'option_values' => null]);
        }

        DB::table('order_items')->whereNotNull('option')->whereIn('product_id', DB::table('color_product')->select('product_id'))
            ->update(['option_label' => 'Color']);
    }

    public function down(): void
    {
        // Regresa los colores propios a la "Opción a elegir"
        $byProduct = DB::table('color_product')
            ->join('colors', 'colors.id', '=', 'color_product.color_id')
            ->orderBy('colors.name')
            ->get(['color_product.product_id', 'colors.name'])
            ->groupBy('product_id');

        foreach ($byProduct as $productId => $rows) {
            DB::table('products')->where('id', $productId)->whereNull('option_label')->update([
                'option_label' => 'Color',
                'option_values' => json_encode($rows->pluck('name')->values()->all()),
            ]);
        }

        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('option_label'));
        Schema::dropIfExists('color_product');
        Schema::dropIfExists('colors');
    }
};
