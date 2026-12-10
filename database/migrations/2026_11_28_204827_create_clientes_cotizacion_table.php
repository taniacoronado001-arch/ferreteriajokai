<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes_cotizacion', function (Blueprint $table) {
            $table->increments('id_cliente_cotizacion');

            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->unsignedInteger('id_tipo_usuario');
            $table->string('nombre', 150);
            // Persona natural: cédula. Empresa: razón social y NIT.
            $table->string('cedula', 20)->nullable();
            $table->string('razon_social', 200)->nullable();
            $table->string('nit', 20)->nullable();
            $table->string('email', 150);
            $table->string('telefono', 30);
            $table->string('direccion', 150)->nullable();
            $table->unsignedInteger('id_municipio');
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
            $table->index('id_tipo_usuario');
            $table->index('id_municipio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes_cotizacion');
    }
};