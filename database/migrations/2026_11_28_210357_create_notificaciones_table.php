<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->increments('id_notificacion');

            $table->unsignedBigInteger('id_usuario');
            $table->string('mensaje', 500);
            $table->enum('tipo_notificacion', ['COTIZACION', 'PEDIDO', 'PAGO', 'INVENTARIO', 'PROMOCION', 'SISTEMA']);
            $table->boolean('leida')->default(false);
            $table->timestamps();
            $table->index(['id_usuario', 'leida']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};