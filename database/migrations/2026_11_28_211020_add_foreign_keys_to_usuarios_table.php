<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // id_municipio → municipios
            $table->foreign('id_municipio')
                ->references('id_municipio')
                ->on('municipios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_rol → roles
            $table->foreign('id_rol')
                ->references('id_rol')
                ->on('roles')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_tipo_usuario → tipos_usuario
            $table->foreign('id_tipo_usuario')
                ->references('id_tipo_usuario')
                ->on('tipos_usuario')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // id_sucursal → sucursales
            $table->foreign('id_sucursal')
                ->references('id_sucursal')
                ->on('sucursales')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['id_municipio']);
            $table->dropForeign(['id_rol']);
            $table->dropForeign(['id_tipo_usuario']);
            $table->dropForeign(['id_sucursal']);
        });
    }
};