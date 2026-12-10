<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            // id_usuario → usuarios
            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_cliente_cotizacion → clientes_cotizacion
            $table->foreign('id_cliente_cotizacion')
                ->references('id_cliente_cotizacion')
                ->on('clientes_cotizacion')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_sucursal → sucursales
            $table->foreign('id_sucursal')
                ->references('id_sucursal')
                ->on('sucursales')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_usuario_responsable → usuarios
            $table->foreign('id_usuario_responsable')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_estado_cotizacion → estados_cotizacion
            $table->foreign('id_estado_cotizacion')
                ->references('id_estado_cotizacion')
                ->on('estados_cotizacion')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropForeign(['id_usuario']);
            $table->dropForeign(['id_cliente_cotizacion']);
            $table->dropForeign(['id_sucursal']);
            $table->dropForeign(['id_usuario_responsable']);
            $table->dropForeign(['id_estado_cotizacion']);
        });
    }
};