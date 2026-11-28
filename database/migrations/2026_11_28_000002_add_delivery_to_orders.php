<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Solo agrega: forma de entrega y local donde se recoge
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_method', 20)->nullable()->after('shipping_cents');
            $table->foreignId('pickup_branch_id')->nullable()->after('delivery_method')->constrained('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_branch_id');
            $table->dropColumn('delivery_method');
        });
    }
};
