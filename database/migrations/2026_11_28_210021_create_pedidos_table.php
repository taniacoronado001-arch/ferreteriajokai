<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->increments('id_pedido');

            // Consecutivo visible para el cliente, ej. PED-2026-0001
            $table->string('numero_pedido', 20)->unique();

            $table->unsignedBigInteger('id_usuario');
            // Una cotización solo puede convertirse en un pedido
            $table->unsignedInteger('id_cotizacion')->nullable()->unique();
            $table->unsignedInteger('id_sucursal');
            $table->unsignedInteger('id_tipo_pedido');
            $table->unsignedInteger('id_estado_pedido');

            $table->dateTime('fecha_pedido');
            // Productos + costo de domicilio
            $table->decimal('valor_total', 14, 2);

            // Entrega
            $table->boolean('domicilio')->default(false);
            $table->decimal('costo_domicilio', 12, 2)->default(0);
            $table->string('direccion_entrega', 150)->nullable();
            $table->unsignedInteger('id_municipio_entrega')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
            $table->index('id_cotizacion');
            $table->index('id_sucursal');
            $table->index('id_tipo_pedido');
            $table->index('id_estado_pedido');
            $table->index('id_municipio_entrega');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};