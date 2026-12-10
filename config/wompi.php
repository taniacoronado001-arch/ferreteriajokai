<?php

/*
 * Pagos con Wompi (tarjeta de crédito y débito, PSE y Nequi).
 * Los valores se leen del .env. Para pruebas use SIEMPRE las llaves de pruebas
 * (pub_test_... y test_integrity_...) y la URL sandbox.
 */
return [
    // true = pantalla de pago de DEMOSTRACIÓN (solo funciona con APP_ENV=local).
    'simulado' => (bool) env('WOMPI_SIMULADO', false),

    'llave_publica' => env('WOMPI_PUBLIC_KEY'),
    'secreto_integridad' => env('WOMPI_INTEGRITY_SECRET'),

    // Pruebas: https://sandbox.wompi.co/v1   ·   Producción: https://production.wompi.co/v1
    'url_api' => env('WOMPI_API_URL', 'https://sandbox.wompi.co/v1'),
    'url_checkout' => env('WOMPI_CHECKOUT_URL', 'https://checkout.wompi.co/p/'),

    // Valor fijo del domicilio en pesos (0 = sin costo). Lo define la ferretería.
    'costo_domicilio' => (int) env('COSTO_DOMICILIO', 0),
];
