<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->increments('id_auditoria');

            // Si se elimina el usuario, el registro se conserva
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->string('accion', 100);
            $table->string('modulo', 100);
            $table->text('descripcion')->nullable();
            $table->string('ip_usuario', 45)->nullable();
            $table->dateTime('fecha_hora')->useCurrent();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};