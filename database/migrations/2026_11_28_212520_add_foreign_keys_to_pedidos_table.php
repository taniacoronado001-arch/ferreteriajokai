<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            // id_usuario → usuarios
            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_cotizacion → cotizaciones
            $table->foreign('id_cotizacion')
                ->references('id_cotizacion')
                ->on('cotizaciones')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_sucursal → sucursales
            $table->foreign('id_sucursal')
                ->references('id_sucursal')
                ->on('sucursales')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_tipo_pedido → tipos_pedido
            $table->foreign('id_tipo_pedido')
                ->references('id_tipo_pedido')
                ->on('tipos_pedido')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_estado_pedido → estados_pedido
            $table->foreign('id_estado_pedido')
                ->references('id_estado_pedido')
                ->on('estados_pedido')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_municipio_entrega → municipios
            $table->foreign('id_municipio_entrega')
                ->references('id_municipio')
                ->on('municipios')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['id_usuario']);
            $table->dropForeign(['id_cotizacion']);
            $table->dropForeign(['id_sucursal']);
            $table->dropForeign(['id_tipo_pedido']);
            $table->dropForeign(['id_estado_pedido']);
            $table->dropForeign(['id_municipio_entrega']);
        });
    }
};