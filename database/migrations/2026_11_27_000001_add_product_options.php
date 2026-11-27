<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Solo agrega: una opción por producto (color, etiqueta) y la elegida en cada partida
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('option_label', 40)->nullable()->after('size');
            $table->json('option_values')->nullable()->after('option_label');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('option', 100)->nullable()->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('option'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['option_label', 'option_values']));
    }
};
