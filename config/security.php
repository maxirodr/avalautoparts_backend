<?php

declare(strict_types=1);

return [
    // En producción toda petición HTTP se redirige a HTTPS y las URLs se generan con https://.
    'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV') === 'production'),

    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),

    // IPs del proxy inverso / balanceador (separadas por coma) o "*". Vacío = ninguno.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
