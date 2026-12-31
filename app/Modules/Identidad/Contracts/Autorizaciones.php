<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/** Autorización de un superior, el mecanismo común de "las excepciones siempre dejan huella" (§6.5). */
interface Autorizaciones
{
    /**
     * Pide la autorización y avisa a quienes pueden darla. Idempotente: con un pedido pendiente del mismo tipo
     * sobre el mismo sujeto, devuelve ese. Si el cliente configuró que no hace falta, aplica la acción ya mismo.
     * El permiso para pedir lo verifica el módulo dueño en su ruta.
     */
    public function solicitar(SolicitudDeAutorizacion $solicitud): ResultadoDeSolicitud;

    /** El uuid del pedido que está esperando sobre ese sujeto, para mostrarlo en su ficha; null si no hay. */
    public function pendienteDe(string $tipo, string $sujetoTipo, int $sujetoId): ?string;

    /**
     * Todos los pedidos que esperan sobre esos sujetos, del tipo que sean, en lote: para que la ficha del sujeto
     * (la orden) diga qué autorización espera y lleve a ella.
     *
     * @param  list<int>  $sujetoIds
     * @return array<int, list<AutorizacionPendiente>> por sujeto_id; los que no esperan nada no vienen
     */
    public function pendientesSobre(string $sujetoTipo, array $sujetoIds): array;
}
