<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_carrito', function (Blueprint $table) {
            // id_carrito → carritos
            $table->foreign('id_carrito')
                ->references('id_carrito')
                ->on('carritos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // id_producto → productos
            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('detalle_carrito', function (Blueprint $table) {
            $table->dropForeign(['id_carrito']);
            $table->dropForeign(['id_producto']);
        });
    }
};