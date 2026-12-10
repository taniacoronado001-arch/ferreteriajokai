<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizaciones', function (Blueprint $table) {
            $table->increments('id_cotizacion');

            // Consecutivo visible para el cliente, ej. COT-2026-0001
            $table->string('numero_cotizacion', 20)->unique();

            // Cliente registrado (vacío si cotizó sin cuenta)
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->unsignedInteger('id_cliente_cotizacion');
            // Sucursal que atiende y empleado que responde
            $table->unsignedInteger('id_sucursal');
            $table->unsignedBigInteger('id_usuario_responsable')->nullable();
            $table->unsignedInteger('id_estado_cotizacion');

            $table->dateTime('fecha_solicitud');
            $table->dateTime('fecha_respuesta')->nullable();
            // Hasta cuándo es válido el precio cotizado
            $table->date('fecha_vencimiento')->nullable();

            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('valor_descuento', 14, 2)->default(0);
            $table->decimal('valor_total', 14, 2)->default(0);

            $table->text('observaciones_cliente')->nullable();
            $table->text('observaciones_administrador')->nullable();
            $table->timestamps();

            // Índices para las llaves foráneas de la fase 3
            $table->index('id_usuario');
            $table->index('id_cliente_cotizacion');
            $table->index('id_sucursal');
            $table->index('id_usuario_responsable');
            $table->index('id_estado_cotizacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizaciones');
    }
};