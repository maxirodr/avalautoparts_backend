<?php

declare(strict_types=1);

return [
    // Peticiones por minuto del grupo "api" (por usuario autenticado o por IP).
    'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),

    'pagination' => [
        'default_per_page' => (int) env('API_DEFAULT_PER_PAGE', 25),
        'max_per_page' => (int) env('API_MAX_PER_PAGE', 100),
    ],
];
