<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            // id_pedido → pedidos
            $table->foreign('id_pedido')
                ->references('id_pedido')
                ->on('pedidos')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_metodo_pago → metodos_pago
            $table->foreign('id_metodo_pago')
                ->references('id_metodo_pago')
                ->on('metodos_pago')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['id_pedido']);
            $table->dropForeign(['id_metodo_pago']);
        });
    }
};