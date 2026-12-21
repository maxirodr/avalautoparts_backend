<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** Qué pasó con cada renglón del listado del día (§6.3): nada se descarta sin decirlo. */
final readonly class ResultadoDelListado
{
    public const string CARGADA = 'cargada';

    public const string YA_ESTABA = 'ya_estaba';

    public const string OTRA_FECHA = 'otra_fecha';

    public const string SIN_TRAMITE = 'sin_tramite';

    public const string VARIOS_TRAMITES = 'varios_tramites';

    public const string SIN_FECHA = 'sin_fecha';

    public const string FECHA_FUTURA = 'fecha_futura';

    public function __construct(
        public int $fila,
        public string $dominio,
        public ?string $fecha,
        public string $resultado,
        public ?string $tramiteUuid = null,
        public ?string $fechaCargada = null,
    ) {}
}
