<?php

/*
|--------------------------------------------------------------------------
| Pasarela de pagos Wompi
|--------------------------------------------------------------------------
|
| Las llaves se obtienen en comercios.wompi.co → Desarrolladores. Las de
| pruebas (Sandbox) empiezan por pub_test_, prv_test_, test_integrity_ y
| test_events_; las de producción por pub_prod_, prv_prod_, prod_integrity_
| y prod_events_. Nunca se suben a GitHub: van sólo en el .env del servidor.
|
| Mientras falten la llave pública o el secreto de integridad, Wompi no se
| ofrece como método de pago en el checkout.
|
*/

return [

    'llave_publica' => env('WOMPI_PUBLIC_KEY'),

    'llave_privada' => env('WOMPI_PRIVATE_KEY'),

    'secreto_integridad' => env('WOMPI_INTEGRITY_SECRET'),

    'secreto_eventos' => env('WOMPI_EVENTS_SECRET'),

    // true = ambiente de pruebas (Sandbox), false = producción (dinero real).
    'sandbox' => (bool) env('WOMPI_SANDBOX', true),

    'url_api_sandbox' => 'https://sandbox.wompi.co/v1',

    'url_api_produccion' => 'https://production.wompi.co/v1',

    'url_checkout' => 'https://checkout.wompi.co/p/',

    // Minutos que tiene el cliente para pagar; después Wompi no acepta el pago
    // y el pedido pendiente se cancela automáticamente, devolviendo el stock.
    'minutos_para_pagar' => (int) env('WOMPI_MINUTOS_PARA_PAGAR', 60),

];
