<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Shared\Auth\Actor;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;

/**
 * «Cliente esperando» con un límite por vendedor (§6.5): cuenta sus órdenes abiertas marcadas así. Pasarlo pide
 * la autorización de un superior, siempre (D-153); mientras tanto la orden sale como normal.
 */
final readonly class Prioridad
{
    public const string TIPO = 'prioridad_sobre_limite';

    public function __construct(
        private Parametros $parametros,
        private Autorizaciones $autorizaciones,
    ) {}

    public function limite(): int
    {
        return max(0, $this->parametros->entero(OrdenesParametro::ClienteEsperandoLimitePorVendedor));
    }

    public function usadas(int $vendedorId): int
    {
        return OrdenDesarme::query()
            ->where('vendedor_id', $vendedorId)
            ->where('prioridad', PrioridadOrden::ClienteEsperando->value)
            ->whereIn('estado', EstadoOrden::abiertas())
            ->count();
    }

    /** Dentro de la transacción del pedido: bloquea las órdenes del vendedor para que dos pedidos a la vez no pasen el límite. */
    public function hayLugar(int $vendedorId): bool
    {
        DB::table('users')->where('id', $vendedorId)->lockForUpdate()->value('id');

        return $this->usadas($vendedorId) < $this->limite();
    }

    public function pedirPasarElLimite(OrdenDesarme $orden, Actor $actor, ?string $motivo): void
    {
        $texto = $motivo === null || trim($motivo) === '' ? 'Hay un cliente esperando y ya usé las marcas de mi límite' : trim($motivo);

        $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO,
            sujeto: new SujetoDeAutorizacion('orden_desarme', $orden->id, $orden->uuid),
            resumen: 'Marcar «cliente esperando» por encima del límite',
            motivo: mb_substr($texto, 0, SolicitudDeAutorizacion::TEXTO_MAX),
            actor: $actor,
            datos: ['orden_uuid' => $orden->uuid, 'limite' => $this->limite()],
        ));
    }
}
