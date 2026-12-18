<?php

declare(strict_types=1);

return [
    /*
    | Disco privado donde viven los archivos (ADR-007 §3). `local` = storage/app/private, fuera de public/.
    | Nunca un disco público: se sirven por endpoint autorizado del módulo dueño.
    */
    'disco' => env('ARCHIVOS_DISCO', 'local'),
];
