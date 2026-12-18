<?php

declare(strict_types=1);

/*
| Procesos de fondo que administra Supervisord (nunca crontab).
| `php artisan supervisor:sync` genera un .conf por programa en `config_path`
| y, si encuentra supervisorctl, corre `reread` + `update`.
| Colas: una por programa (docs/arquitectura.md §8).
*/

$worker = static fn (string $queue, int $numprocs): array => [
    'command' => "queue:work --queue={$queue} --sleep=3 --tries=3 --max-time=3600",
    'numprocs' => $numprocs,
    'stopwaitsecs' => 3600,
];

return [
    // Directorio donde Supervisord incluye los .conf (en el servidor: /etc/supervisor/conf.d).
    'config_path' => env('SUPERVISOR_CONFIG_PATH', storage_path('supervisor')),

    // Prefijo de cada programa y de cada archivo: permite borrar los que ya no existen sin tocar ajenos.
    'program_prefix' => env('SUPERVISOR_PROGRAM_PREFIX', 'avalautoparts'),

    // Usuario del sistema que corre los procesos (el dueño del código en el servidor).
    'user' => env('SUPERVISOR_USER', 'www-data'),

    'php_binary' => env('SUPERVISOR_PHP_BINARY', PHP_BINARY),

    'log_path' => env('SUPERVISOR_LOG_PATH') ?: storage_path('logs'),

    // Ruta de supervisorctl. Vacío = se busca en el PATH; si no está, solo se escriben los .conf.
    'supervisorctl' => env('SUPERVISORCTL_BINARY'),

    'programs' => [
        'queue-default' => $worker('default', (int) env('SUPERVISOR_DEFAULT_WORKERS', 2)),
        // Proyección del mostrador: prioridad alta, tiene que estar al día en segundos.
        'queue-proyecciones' => $worker('proyecciones', (int) env('SUPERVISOR_PROYECCIONES_WORKERS', 1)),
        'queue-avisos' => $worker('avisos', 1),
        // Un solo proceso: junto con el limitador "mail" garantiza 1 envío por segundo.
        // Sin --tries: el corte lo da retryUntil() de QueuedMailable (el limitador re-encola).
        'queue-mail' => [
            'command' => 'queue:work --queue=mail --sleep=1 --max-time=3600',
            'numprocs' => 1,
            'stopwaitsecs' => 3600,
        ],
        // Un solo proceso: serializa la emisión por razón social y punto de venta (ADR-005).
        'queue-facturacion' => $worker('facturacion', 1),
        'queue-importacion' => $worker('importacion', 1),
        'queue-archivos' => $worker('archivos', 1),
        'scheduler' => [
            'command' => 'schedule:work',
            'numprocs' => 1,
            'stopwaitsecs' => 60,
        ],
    ],
];
