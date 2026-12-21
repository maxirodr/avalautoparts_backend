<?php

declare(strict_types=1);

return [

    /*
    | Pie del formulario de la baja (§6.3): el código de inscripción con el que Aval firma la declaración jurada de
    | piezas recuperables. Es un dato real de la empresa: solo en el `.env` del servidor, nunca en el repo.
    */
    'declaracion' => [
        'codigo_inscripcion' => env('TRAMITES_CODIGO_INSCRIPCION'),
    ],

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
