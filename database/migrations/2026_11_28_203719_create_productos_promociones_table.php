<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos_promociones', function (Blueprint $table) {
            $table->increments('id_producto_promocion');

            $table->unsignedInteger('id_producto');
            $table->unsignedInteger('id_promocion');
            $table->timestamps();
            $table->unique(['id_producto', 'id_promocion']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_producto');
            $table->index('id_promocion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos_promociones');
    }
};