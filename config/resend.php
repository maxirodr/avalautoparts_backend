<?php

declare(strict_types=1);

return [
    'api_key' => env('RESEND_API_KEY'),

    // El webhook de Resend queda apagado: no se usa y sería un endpoint público sin firma.
    // Si se activa, RESEND_WEBHOOK_SECRET es obligatorio.
    'routes' => (bool) env('RESEND_ROUTES', false),

    'domain' => env('RESEND_DOMAIN'),

    'path' => env('RESEND_PATH', 'resend'),

    'webhook' => [
        'secret' => env('RESEND_WEBHOOK_SECRET'),
        'tolerance' => (int) env('RESEND_WEBHOOK_TOLERANCE', 300),
    ],

    'middleware' => [],
];
