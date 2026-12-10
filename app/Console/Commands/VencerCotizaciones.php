<?php

namespace App\Console\Commands;

use App\Models\Auditoria;
use App\Models\Cotizacion;
use App\Models\EstadoCotizacion;
use Illuminate\Console\Command;

class VencerCotizaciones extends Command
{
    protected $signature = 'cotizaciones:vencer';

    protected $description = 'Marca como «Vencida» las cotizaciones ya respondidas cuya fecha de vencimiento pasó';

    public function handle(): int
    {
        $cotizadas = EstadoCotizacion::idDe(EstadoCotizacion::COTIZADA);
        $vencida = EstadoCotizacion::idDe(EstadoCotizacion::VENCIDA);

        $total = Cotizacion::query()
            ->where('id_estado_cotizacion', $cotizadas)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', now()->toDateString())
            ->update(['id_estado_cotizacion' => $vencida]);

        if ($total > 0) {
            Auditoria::registrar('vencer', 'Cotizaciones', "{$total} cotización(es) marcadas como vencidas por fecha");
        }

        $this->info("Cotizaciones vencidas: {$total}");

        return self::SUCCESS;
    }
}