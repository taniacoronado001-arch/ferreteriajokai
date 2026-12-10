<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sucursales', function (Blueprint $table) {
            // id_tienda → tiendas
            $table->foreign('id_tienda')
                ->references('id_tienda')
                ->on('tiendas')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_usuario_administrador → usuarios
            $table->foreign('id_usuario_administrador')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_municipio → municipios
            $table->foreign('id_municipio')
                ->references('id_municipio')
                ->on('municipios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('sucursales', function (Blueprint $table) {
            $table->dropForeign(['id_tienda']);
            $table->dropForeign(['id_usuario_administrador']);
            $table->dropForeign(['id_municipio']);
        });
    }
};