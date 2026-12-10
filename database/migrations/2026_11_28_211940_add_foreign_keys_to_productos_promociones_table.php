<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos_promociones', function (Blueprint $table) {
            // id_producto → productos
            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // id_promocion → promociones
            $table->foreign('id_promocion')
                ->references('id_promocion')
                ->on('promociones')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('productos_promociones', function (Blueprint $table) {
            $table->dropForeign(['id_producto']);
            $table->dropForeign(['id_promocion']);
        });
    }
};