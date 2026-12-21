<?php

declare(strict_types=1);

return [
    /*
    | La cotización del Banco Nación (§6.1) sale de un servicio público que guarda el histórico por día.
    */
    'cotizacion' => [
        'url' => env('CASOS_COTIZACION_URL', 'https://api.argentinadatos.com/v1/cotizaciones/dolares/oficial'),
    ],
];
