<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Contracts\PiezaMigrada;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Una pieza del stock que ya está cargado en el sistema actual (§10, modelo de datos §16.2): entra confirmada y
 * disponible, en la estantería con el nombre de hoy (se crea si el depósito no la tiene). Sin estantería queda
 * desarmada en el depósito, que es lo que es: ya fuera del vehículo y sin lugar cargado. Con caso sale de su RP;
 * sin caso es la pieza comprada a otro desarmadero, que se identifica por su código interno (DM-06).
 */
final readonly class RegisterPiezaMigradaAction
{
    private const int LARGO_CODIGO = 20;

    private const int LARGO_NUMERO_GRABADO = 40;

    private const int LARGO_ESTANTERIA = 40;

    public function __construct(
        private CasoLookup $casos,
        private CatalogoPiezas $catalogo,
        private TramiteDeCaso $tramites,
        private GuardarEstanteriaAction $estanterias,
        private RegisterPiezaAction $registrar,
    ) {}

    public function execute(PiezaMigrada $migrada, ?int $actorId): Pieza
    {
        $codigo = self::texto($migrada->codigoInternoLegado, self::LARGO_CODIGO, 'El código interno');
        $codigoAuto = self::texto($migrada->codigoInternoAutoLegado, self::LARGO_CODIGO, 'El código interno del vehículo');
        $numeroGrabado = self::texto($migrada->numeroGrabado, self::LARGO_NUMERO_GRABADO, 'El número grabado');
        $nombreEstanteria = self::texto($migrada->estanteria, self::LARGO_ESTANTERIA, 'El nombre de la estantería');

        $rp = null;
        if ($migrada->casoId !== null) {
            $rp = ($this->casos->porId($migrada->casoId) ?? throw new ReglaDeNegocioException('caso_inexistente', 'El vehículo de esa pieza no está cargado.'))->rp;
        } elseif ($codigo === null) {
            throw new ReglaDeNegocioException('pieza_legada_sin_codigo', 'Una pieza sin vehículo se identifica por su código interno, y no lo tiene.');
        }

        if ($this->catalogo->porId($migrada->piezaCatalogoId) === null) {
            throw new ReglaDeNegocioException('pieza_catalogo_inexistente', 'Esa pieza no está en el catálogo.');
        }

        $this->estanterias->verificarDeposito($migrada->ubicacionId);
        $estanteria = $nombreEstanteria === null ? null : $this->estanteria($migrada->ubicacionId, $nombreEstanteria, $actorId);

        return $this->registrar->execute(new NuevaPieza(
            casoId: $migrada->casoId,
            rp: $rp,
            piezaCatalogoId: $migrada->piezaCatalogoId,
            conDocumentacion: $migrada->conDocumentacion,
            origen: OrigenPieza::Migracion,
            confirmacion: ConfirmacionPieza::Confirmada,
            situacion: $estanteria === null ? SituacionPieza::Desarmada : SituacionPieza::EnEstanteria,
            estanteriaId: $estanteria?->id,
            ubicacionId: $estanteria === null ? $migrada->ubicacionId : null,
            codigoInternoLegado: $codigo,
            codigoInternoAutoLegado: $codigoAuto,
            motivo: 'Cargada del stock del sistema anterior',
            numeroGrabado: $numeroGrabado,
            tramiteFinalizado: $migrada->conDocumentacion && $migrada->casoId !== null ? $this->tramiteFinalizado($migrada->casoId) : null,
        ), $actorId);
    }

    private function estanteria(int $ubicacionId, string $nombre, ?int $actorId): Estanteria
    {
        return Estanteria::query()->where('ubicacion_id', $ubicacionId)->where('nombre', $nombre)->first()
            ?? $this->estanterias->alta($ubicacionId, $nombre, TipoEstanteria::Estanteria, null, $actorId);
    }

    private function tramiteFinalizado(int $casoId): bool
    {
        return ($this->tramites->pasos([$casoId])[$casoId] ?? null) === RegistroTramitesMigrados::FINALIZADO;
    }

    private static function texto(?string $valor, int $largo, string $que): ?string
    {
        $valor = $valor === null ? null : trim($valor);
        if ($valor === null || $valor === '') {
            return null;
        }

        if (mb_strlen($valor) > $largo) {
            throw new ReglaDeNegocioException('dato_demasiado_largo', "{$que} tiene más de {$largo} caracteres.");
        }

        return $valor;
    }
}
