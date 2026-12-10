<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->increments('id_pago');

            $table->unsignedInteger('id_pedido');
            $table->unsignedInteger('id_metodo_pago');
            $table->dateTime('fecha_pago')->nullable();
            $table->decimal('valor_pago', 14, 2);
            $table->enum('estado_pago', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            // Referencia que devuelve la pasarela de pagos
            $table->string('referencia_pago', 100)->nullable()->unique();
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_pedido');
            $table->index('id_metodo_pago');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};