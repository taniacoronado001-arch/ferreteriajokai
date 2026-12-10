<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados_cotizacion', function (Blueprint $table) {
            $table->increments('id_estado_cotizacion');

            $table->string('nombre_estado_cotizacion', 50)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estados_cotizacion');
    }
};