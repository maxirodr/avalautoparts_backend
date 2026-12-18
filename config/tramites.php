<?php

declare(strict_types=1);

return [

    /*
    | Lectura de la planilla PDF del ente (ADR-009 §1). Usa poppler-utils (`pdftotext`, `pdfinfo`).
    | En el servidor: `apt-get install poppler-utils` (quedan en el PATH; dejar vacío el directorio).
    | En Windows: carpeta `Library\bin` de un poppler portable, fuera del repo.
    */
    'planilla_ente' => [
        'poppler_bin_dir' => env('POPPLER_BIN_DIR', ''),
        'timeout_segundos' => 30,
        'maximo_bytes' => 10 * 1024 * 1024,
        'maximo_paginas' => 20,
    ],

];
