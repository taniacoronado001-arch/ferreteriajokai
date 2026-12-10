<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            // id_inventario → inventarios
            $table->foreign('id_inventario')
                ->references('id_inventario')
                ->on('inventarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_usuario → usuarios
            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_pedido → pedidos
            $table->foreign('id_pedido')
                ->references('id_pedido')
                ->on('pedidos')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->dropForeign(['id_inventario']);
            $table->dropForeign(['id_usuario']);
            $table->dropForeign(['id_pedido']);
        });
    }
};