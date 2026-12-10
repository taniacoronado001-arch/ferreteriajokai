<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventarios', function (Blueprint $table) {
            $table->increments('id_inventario');

            $table->unsignedInteger('id_producto');
            $table->unsignedInteger('id_sucursal');
            // Decimal porque hay productos que se venden por metro, kilo o libra
            $table->decimal('stock', 12, 2)->default(0);
            // Por debajo de este valor se genera una alerta de reposición
            $table->decimal('stock_minimo', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['id_producto', 'id_sucursal']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_producto');
            $table->index('id_sucursal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};