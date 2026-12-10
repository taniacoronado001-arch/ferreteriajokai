<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Cédula (persona natural) o NIT (empresa). Es opcional porque el
            // personal de la ferretería no siempre lo necesita.
            $table->string('documento', 20)->nullable()->unique()->after('telefono');

            // Solo para empresas: nombre legal que aparecerá en cotizaciones y facturas.
            $table->string('razon_social', 200)->nullable()->after('documento');

            // Fecha en que la persona autorizó el tratamiento de sus datos personales.
            $table->dateTime('fecha_aceptacion_datos')->nullable()->after('razon_social');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['documento']);
            $table->dropColumn(['documento', 'razon_social', 'fecha_aceptacion_datos']);
        });
    }
};