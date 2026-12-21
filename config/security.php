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
        'numero_motor', 'numero_chasis', 'firma', 'buscar', 'oblea',
        'emails', 'direccion', 'numero_siniestro', 'numero_formulario', 'numero_control',
        'numero_certificado_baja', 'numero_tramite', 'datos_retiro',
        'comprador', 'poliza', 'expediente',
    ],

    // Límites del acceso (seguridad §6): por usuario + IP y por IP, en la ventana indicada.
    'login' => [
        'max_por_usuario' => (int) env('LOGIN_MAX_POR_USUARIO', 5),
        'max_por_ip' => (int) env('LOGIN_MAX_POR_IP', 20),
        'ventana_segundos' => (int) env('LOGIN_VENTANA_SEGUNDOS', 60),
    ],

    'recuperacion' => [
        'max_por_correo' => (int) env('RECUPERACION_MAX_POR_CORREO', 3),
        'max_por_ip' => (int) env('RECUPERACION_MAX_POR_IP', 10),
        'ventana_segundos' => (int) env('RECUPERACION_VENTANA_SEGUNDOS', 3600),
    ],

    // Solo entornos no productivos: contraseña de los usuarios <rol>@e2e.test (E2eUsuariosSeeder).
    'e2e_password' => env('E2E_PASSWORD'),
];
