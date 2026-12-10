<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->increments('id_producto');

            // Referencia interna o código de barras
            $table->string('codigo_producto', 40)->unique();
            $table->string('nombre_producto', 200);
            $table->text('descripcion')->nullable();
            $table->text('caracteristicas')->nullable();

            // Precio de venta con IVA incluido, en pesos colombianos
            $table->decimal('precio_producto', 12, 2);

            $table->unsignedInteger('id_categoria');
            $table->unsignedInteger('id_marca')->nullable();
            $table->unsignedInteger('id_unidad_medida');

            // Peso por unidad de venta, en kilogramos
            $table->decimal('peso', 10, 3)->nullable();
            $table->string('fotografia', 255)->nullable();
            // Para mostrarlo en la página de inicio
            $table->boolean('destacado')->default(false);
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamps();
            $table->index('nombre_producto');

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_categoria');
            $table->index('id_marca');
            $table->index('id_unidad_medida');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};