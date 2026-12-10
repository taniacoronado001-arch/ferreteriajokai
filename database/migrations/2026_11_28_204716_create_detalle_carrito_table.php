<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_carrito', function (Blueprint $table) {
            $table->increments('id_detalle_carrito');

            $table->unsignedInteger('id_carrito');
            $table->unsignedInteger('id_producto');
            $table->decimal('cantidad', 12, 2);
            // Precio del producto cuando el cliente lo agregó
            $table->decimal('precio_unitario', 12, 2);
            $table->timestamps();
            $table->unique(['id_carrito', 'id_producto']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_carrito');
            $table->index('id_producto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_carrito');
    }
};