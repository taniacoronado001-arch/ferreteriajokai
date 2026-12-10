<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table) {
            $table->increments('id_municipio');

            $table->string('codigo_divipola', 5)->unique();
            $table->string('nombre_municipio', 100);
            $table->unsignedInteger('id_departamento');
            $table->timestamps();
            $table->unique(['id_departamento', 'nombre_municipio']);

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_departamento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('municipios');
    }
};