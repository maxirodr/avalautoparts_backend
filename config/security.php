<?php

declare(strict_types=1);

return [
    // En producción toda petición HTTP se redirige a HTTPS y las URLs se generan con https://.
    'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV') === 'production'),

    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),

    // IPs del proxy inverso / balanceador (separadas por coma) o "*". Vacío = ninguno.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Claves de input que nunca se escriben en los logs (datos personales, fiscales y secretos).
    // Se comparan sin distinguir mayúsculas y en cualquier nivel de anidamiento.
    'log_redacted_keys' => [
        'password', 'password_confirmation', 'current_password', 'token', 'secret',
        'clave_fiscal', 'api_key', 'cuit', 'dni', 'documento', 'numero_documento',
        'domicilio', 'email', 'telefono', 'dominio', 'patente',
        'numero_motor', 'numero_chasis', 'firma',
    ],
];
