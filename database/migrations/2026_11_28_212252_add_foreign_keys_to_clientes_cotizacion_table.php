<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes_cotizacion', function (Blueprint $table) {
            // id_usuario → usuarios
            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            // id_tipo_usuario → tipos_usuario
            $table->foreign('id_tipo_usuario')
                ->references('id_tipo_usuario')
                ->on('tipos_usuario')
                ->restrictOnDelete()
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
        Schema::table('clientes_cotizacion', function (Blueprint $table) {
            $table->dropForeign(['id_usuario']);
            $table->dropForeign(['id_tipo_usuario']);
            $table->dropForeign(['id_municipio']);
        });
    }
};