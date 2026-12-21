<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\DocumentoDelMotor;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use LogicException;

/**
 * En el 04CAM el motor entra al stock al cargar el caso, con su propia documentación (§6.1, §6.4). Si el formulario
 * escaneado se sube después, se ata a la misma pieza. Repetirlo no carga otro motor.
 */
final readonly class CargarMotorDel04camAction
{
    private const string TIPO_04CAM = 'baja_04cam';

    /** "Motor semiarmado" en el catálogo oficial del ente. */
    private const string CODIGO_MOTOR = '0200';

    public function __construct(
        private CasoLookup $casos,
        private DocumentoDelMotor $documento,
        private CatalogoPiezas $catalogo,
        private RegisterPiezaAction $registrar,
    ) {}

    public function execute(int $casoId, ?int $actorId): void
    {
        $caso = $this->casos->porId($casoId);

        if ($caso === null || $caso->rp === null || $caso->tipoCaso !== self::TIPO_04CAM) {
            return;
        }

        $escaneado = $this->documento->escaneadoDe($casoId);
        $motor = Pieza::query()->where(['caso_id' => $casoId, 'origen' => OrigenPieza::Motor04cam->value])->first();

        if ($motor !== null) {
            $motor->update(['documento_caso_id' => $escaneado, 'updated_by' => $actorId]);

            return;
        }

        $catalogo = $this->catalogo->porCodigoOficial(self::CODIGO_MOTOR)
            ?? throw new LogicException('Falta el motor en el catálogo oficial de piezas: corré los seeders.');

        $this->registrar->execute(new NuevaPieza(
            casoId: $casoId,
            rp: $caso->rp,
            piezaCatalogoId: $catalogo->id,
            conDocumentacion: true,
            origen: OrigenPieza::Motor04cam,
            documentoCasoId: $escaneado,
        ), $actorId);
    }
}
