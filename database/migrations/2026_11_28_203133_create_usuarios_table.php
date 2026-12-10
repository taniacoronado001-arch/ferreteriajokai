<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');

            // Datos personales
            $table->string('nombre_usuario', 150);
            $table->string('telefono', 30);
            $table->string('direccion', 150)->nullable();
            $table->unsignedInteger('id_municipio');

            // Acceso (Laravel espera las columnas email y password)
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->rememberToken();

            // Clasificación
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_tipo_usuario');
            // Solo para personal: sucursal donde trabaja. Los clientes lo dejan vacío.
            $table->unsignedInteger('id_sucursal')->nullable();

            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->dateTime('ultimo_acceso')->nullable();
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_municipio');
            $table->index('id_rol');
            $table->index('id_tipo_usuario');
            $table->index('id_sucursal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};