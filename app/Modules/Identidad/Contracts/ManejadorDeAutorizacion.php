<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use BackedEnum;

/**
 * Un tipo de acción que pide la autorización de un superior. Lo implementa el módulo dueño de la acción y lo
 * registra en su provider: `$this->app->tag([AnulacionDeCaso::class], ManejadorDeAutorizacion::TAG)`.
 */
interface ManejadorDeAutorizacion
{
    public const string TAG = 'identidad.autorizaciones';

    /** Código estable en snake_case, hasta 48 caracteres (`anular_caso`). */
    public function tipo(): string;

    /** Cómo lo lee el cliente: "Anular un caso". */
    public function nombre(): string;

    /** El casillero de la matriz que tiene que tener quien autoriza. */
    public function permisoQueAutoriza(): BackedEnum|string;

    /** false si el documento exige la autorización siempre: el cliente no la puede apagar. */
    public function sePuedeDesactivar(): bool;

    /**
     * Aplica la acción. Corre en la misma transacción que la aprobación: si lanza, el pedido sigue pendiente.
     * Tiene que volver a validar que la acción todavía corresponde (pudo pasar tiempo desde el pedido).
     */
    public function alAprobar(AutorizacionResuelta $autorizacion): void;

    /** Si hay algo que deshacer al rechazarse; en general, nada. */
    public function alRechazar(AutorizacionResuelta $autorizacion): void;
}
