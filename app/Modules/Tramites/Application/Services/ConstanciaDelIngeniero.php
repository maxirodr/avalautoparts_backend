<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Casos\Contracts\PapelDelCaso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Exceptions\RequiereConfirmacion;

/**
 * La constancia del ingeniero para las piezas con asterisco (§6.3). Los papeles que vuelven firmados están entre los
 * documentos del caso: acá solo se mira si están.
 */
final readonly class ConstanciaDelIngeniero
{
    public const string ANEXO = 'anexo_ingeniero';

    public const string INFORME = 'informe_ingeniero';

    public const string CONSTANCIA = 'constancia_ingeniero';

    public function __construct(private PapelesDelTramite $papeles) {}

    public function haceFalta(Tramite $tramite): bool
    {
        return $tramite->piezas()->where('recuperable', true)->where('requiere_ingeniero', true)->exists();
    }

    /** @return array<string, PapelDelCaso> */
    public function papeles(Tramite $tramite): array
    {
        return $this->papeles->ultimos($tramite->caso_id, [self::ANEXO, self::INFORME, self::CONSTANCIA]);
    }

    /** Sin el informe firmado esas piezas ya no se pueden recuperar: se avisa antes de presentar, y decide la persona. */
    public function avisarSiFalta(Tramite $tramite, bool $confirmado): void
    {
        if ($confirmado || ! $this->haceFalta($tramite)) {
            return;
        }

        $papeles = $this->papeles($tramite);
        if (! isset($papeles[self::ANEXO]) && ! isset($papeles[self::INFORME])) {
            throw new RequiereConfirmacion(
                'falta_anexo_ingeniero',
                'Falta el anexo firmado por el ingeniero. Si se presenta sin él, las piezas que lo exigen no se van a poder recuperar.',
            );
        }
    }
}
