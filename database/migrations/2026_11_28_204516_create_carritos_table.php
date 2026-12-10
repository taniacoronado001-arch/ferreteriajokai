<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carritos', function (Blueprint $table) {
            $table->increments('id_carrito');

            $table->unsignedBigInteger('id_usuario');
            $table->enum('estado', ['activo', 'procesado', 'abandonado'])->default('activo');
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carritos');
    }
};