<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_cotizacion', function (Blueprint $table) {
            // id_cotizacion → cotizaciones
            $table->foreign('id_cotizacion')
                ->references('id_cotizacion')
                ->on('cotizaciones')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // id_producto → productos
            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('detalle_cotizacion', function (Blueprint $table) {
            $table->dropForeign(['id_cotizacion']);
            $table->dropForeign(['id_producto']);
        });
    }
};