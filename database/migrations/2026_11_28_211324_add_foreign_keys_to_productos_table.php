<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // id_categoria → categorias
            $table->foreign('id_categoria')
                ->references('id_categoria')
                ->on('categorias')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_marca → marcas
            $table->foreign('id_marca')
                ->references('id_marca')
                ->on('marcas')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_unidad_medida → unidades_medida
            $table->foreign('id_unidad_medida')
                ->references('id_unidad_medida')
                ->on('unidades_medida')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['id_categoria']);
            $table->dropForeign(['id_marca']);
            $table->dropForeign(['id_unidad_medida']);
        });
    }
};