<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

use BackedEnum;

/**
 * Qué permiso de la matriz elige a quién le llega cada tipo de aviso interno (`avisos/suscripciones/{tipo}`,
 * §5.2 "a quienes ustedes elijan"). Lo declara el módulo que avisa, en el `boot` de su provider:
 * `declarar('factura_faltante', CasosPermiso::Pagos)`. Solo esos: `avisos.configurar` abre un tipo si el tipo lo
 * declara. Un tipo que nadie declaró no existe (404).
 */
final class QuienEligeDestinatarios
{
    /** @var array<string, list<string>> */
    private array $tipos = [];

    public function declarar(string $tipo, BackedEnum|string ...$permisos): void
    {
        Validacion::tipo($tipo);
        $claves = array_map(fn (BackedEnum|string $p): string => $p instanceof BackedEnum ? (string) $p->value : $p, $permisos);
        $this->tipos[$tipo] = array_values(array_unique([...($this->tipos[$tipo] ?? []), ...$claves]));
    }

    public function existe(string $tipo): bool
    {
        return array_key_exists($tipo, $this->tipos);
    }

    /** @return list<string> los que eligen a quién le llega (cualquiera alcanza) */
    public function permisos(string $tipo): array
    {
        return $this->tipos[$tipo] ?? [];
    }
}
