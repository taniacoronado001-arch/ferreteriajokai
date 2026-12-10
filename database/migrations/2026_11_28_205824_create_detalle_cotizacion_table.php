<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_cotizacion', function (Blueprint $table) {
            $table->increments('id_detalle_cotizacion');

            $table->unsignedInteger('id_cotizacion');
            $table->unsignedInteger('id_producto');
            $table->decimal('cantidad', 12, 2);
            // Precio acordado en la cotización (puede diferir del precio actual del catálogo)
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
            $table->unique(['id_cotizacion', 'id_producto']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_cotizacion');
            $table->index('id_producto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_cotizacion');
    }
};