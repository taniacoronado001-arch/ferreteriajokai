<?php

namespace App\Services;

use App\Models\Pago;
use Illuminate\Support\Facades\Http;

/** Comunicación con Wompi: arma el enlace de pago y consulta el resultado real. */
class Wompi
{
    /** Enlace del checkout de Wompi para un pago (el cliente paga allá, no en Jokai). */
    public static function urlCheckout(Pago $pago, string $urlRetorno): string
    {
        $centavos = (int) round(((float) $pago->valor_pago) * 100);
        $moneda = 'COP';
        $firma = hash('sha256', $pago->referencia_pago.$centavos.$moneda.config('wompi.secreto_integridad'));

        return config('wompi.url_checkout').'?'.http_build_query([
            'public-key' => config('wompi.llave_publica'),
            'currency' => $moneda,
            'amount-in-cents' => $centavos,
            'reference' => $pago->referencia_pago,
            'signature:integrity' => $firma,
            'redirect-url' => $urlRetorno,
        ]);
    }

    /** Pregunta a Wompi (servidor a servidor) cómo quedó la transacción. Devuelve null si falla. */
    public static function consultar(string $idTransaccion): ?array
    {
        try {
            $respuesta = Http::acceptJson()->timeout(15)
                ->get(rtrim(config('wompi.url_api'), '/').'/transactions/'.urlencode($idTransaccion));
        } catch (\Throwable $e) {
            return null;
        }

        return $respuesta->successful() ? $respuesta->json('data') : null;
    }

    public static function configurado(): bool
    {
        return filled(config('wompi.llave_publica')) && filled(config('wompi.secreto_integridad'));
    }
}
