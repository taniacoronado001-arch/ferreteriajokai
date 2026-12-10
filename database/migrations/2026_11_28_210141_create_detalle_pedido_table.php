<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_pedido', function (Blueprint $table) {
            $table->increments('id_detalle_pedido');

            $table->unsignedInteger('id_pedido');
            $table->unsignedInteger('id_producto');
            $table->decimal('cantidad', 12, 2);
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
            $table->unique(['id_pedido', 'id_producto']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_pedido');
            $table->index('id_producto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_pedido');
    }
};