<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sucursales', function (Blueprint $table) {
            $table->increments('id_sucursal');

            $table->string('nombre_sucursal', 150);
            $table->unsignedInteger('id_tienda');
            // Puede quedar vacío hasta asignar al administrador
            $table->unsignedBigInteger('id_usuario_administrador')->nullable();
            $table->unsignedInteger('id_municipio');
            $table->string('direccion_sucursal', 150);
            $table->string('telefono_sucursal', 30);
            // Número al que llegan los mensajes del botón de WhatsApp (con indicativo, ej. 573001234567)
            $table->string('whatsapp_sucursal', 20)->nullable();
            $table->string('horario_atencion', 255)->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamps();
            $table->unique(['id_tienda', 'nombre_sucursal']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_tienda');
            $table->index('id_usuario_administrador');
            $table->index('id_municipio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sucursales');
    }
};