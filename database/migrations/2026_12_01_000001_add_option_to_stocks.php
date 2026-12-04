<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Existencias también por la opción del producto (color). '' = sin opción
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->string('option', 100)->default('')->after('scent_id');
        });

        // El índice nuevo antes de quitar el viejo: la llave de branch_id lo necesita
        Schema::table('stocks', function (Blueprint $table) {
            $table->unique(['branch_id', 'product_id', 'scent_id', 'option'], 'stocks_combo_unique');
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'product_id', 'scent_id']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('option', 100)->default('')->after('scent_id');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropColumn('option'));

        Schema::table('stocks', function (Blueprint $table) {
            $table->unique(['branch_id', 'product_id', 'scent_id']);
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropUnique('stocks_combo_unique');
            $table->dropColumn('option');
        });
    }
};
