<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiendas', function (Blueprint $table) {
            $table->increments('id_tienda');

            $table->string('nombre_tienda', 150);
            $table->string('nit', 20)->unique();
            $table->string('correo_tienda', 150)->nullable();
            $table->string('telefono_tienda', 30)->nullable();
            $table->string('logo_tienda', 255)->nullable();
            $table->text('descripcion_tienda')->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiendas');
    }
};