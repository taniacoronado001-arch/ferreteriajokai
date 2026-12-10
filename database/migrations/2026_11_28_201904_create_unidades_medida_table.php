<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_medida', function (Blueprint $table) {
            $table->increments('id_unidad_medida');

            $table->string('nombre_unidad', 50)->unique();
            $table->string('abreviatura', 10)->unique();
            // true para productos que se venden por metro, kilo, libra o litro
            $table->boolean('permite_decimales')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades_medida');
    }
};