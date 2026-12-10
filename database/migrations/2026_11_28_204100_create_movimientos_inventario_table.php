<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->increments('id_movimiento_inventario');

            $table->unsignedInteger('id_inventario');
            // Quién registró el movimiento
            $table->unsignedBigInteger('id_usuario');
            // Si la salida se debe a un pedido, se enlaza aquí
            $table->unsignedInteger('id_pedido')->nullable();

            $table->enum('tipo_movimiento', ['ENTRADA', 'SALIDA', 'AJUSTE']);
            $table->decimal('cantidad', 12, 2);
            $table->decimal('stock_anterior', 12, 2);
            $table->decimal('stock_nuevo', 12, 2);
            $table->dateTime('fecha_movimiento')->useCurrent();
            $table->string('observacion', 255)->nullable();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_inventario');
            $table->index('id_usuario');
            $table->index('id_pedido');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};