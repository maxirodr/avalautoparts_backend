<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Rules\Cuit;
use App\Modules\Importacion\Domain\Rules\Emails;
use App\Modules\Importacion\Domain\Rules\Fecha;
use App\Modules\Importacion\Domain\Rules\Texto;
use App\Shared\Obleas\FormatoObleaDesconocido;
use App\Shared\Obleas\NumeroOblea;

/** Valida y normaliza las celdas de una fila columna por columna, juntando todos los motivos. */
final class ValidadorFila
{
    /** Largo del id del sistema actual en `mapeo_legado.id_origen`. */
    public const int LARGO_ID_ORIGEN = 40;

    /** @var array<string, scalar|list<string>|null> */
    private array $normalizados = [];

    /** @var list<Motivo> */
    private array $motivos = [];

    /** @param  array<string, string>  $valores */
    public function __construct(private readonly array $valores) {}

    public function texto(string $clave, int $largoMaximo, bool $requerido = false): self
    {
        $valor = Texto::limpio($this->valores[$clave] ?? '');

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        if (mb_strlen($valor) > $largoMaximo) {
            $this->motivos[] = Motivo::demasiadoLargo($clave, $largoMaximo);
        }

        $this->normalizados[$clave] = $valor;

        return $this;
    }

    /** Texto de varios renglones (un mensaje): se conservan los saltos de línea. */
    public function parrafo(string $clave, int $largoMaximo, bool $requerido = false): self
    {
        $valor = trim(str_replace(["\r\n", "\r"], "\n", $this->valores[$clave] ?? ''));

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        if (mb_strlen($valor) > $largoMaximo) {
            $this->motivos[] = Motivo::demasiadoLargo($clave, $largoMaximo);
        }

        $this->normalizados[$clave] = $valor;

        return $this;
    }

    public function cuit(string $clave, bool $requerido = false): self
    {
        $valor = Texto::limpio($this->valores[$clave] ?? '');

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        $cuit = Cuit::normalizar($valor);

        if ($cuit === null) {
            $this->motivos[] = Motivo::invalido($clave, 'tienen que ser 11 dígitos con su dígito verificador');
        }

        $this->normalizados[$clave] = $cuit;

        return $this;
    }

    public function emails(string $clave, int $largoMaximo, bool $requerido = false): self
    {
        $emails = Emails::separar($this->valores[$clave] ?? '');

        if ($emails === []) {
            return $this->vacio($clave, $requerido);
        }

        if (! Emails::todosValidos($emails)) {
            $this->motivos[] = Motivo::invalido($clave, 'no tiene forma de correo');
        }

        foreach ($emails as $email) {
            if (mb_strlen($email) > $largoMaximo) {
                $this->motivos[] = Motivo::demasiadoLargo($clave, $largoMaximo);

                break;
            }
        }

        $this->normalizados[$clave] = $emails;

        return $this;
    }

    /** Sí / No (también 1/0, S/N, X para marcado). Vacío = no informado (null). */
    public function siNo(string $clave): self
    {
        $valor = Texto::claveNombre($this->valores[$clave] ?? '');

        $this->normalizados[$clave] = match ($valor) {
            '' => null,
            'si', 's', '1', 'x', 'true', 'verdadero' => true,
            'no', 'n', '0', 'false', 'falso' => false,
            default => $this->siNoInvalido($clave),
        };

        return $this;
    }

    /** Una fecha (AAAA-MM-DD o DD/MM/AAAA): se guarda AAAA-MM-DD. */
    public function fecha(string $clave, bool $requerido = false): self
    {
        $valor = Texto::limpio($this->valores[$clave] ?? '');

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        $fecha = Fecha::normalizar($valor);

        if ($fecha === null) {
            $this->motivos[] = Motivo::invalido($clave, 'se espera una fecha como 31/12/2026');
        }

        $this->normalizados[$clave] = $fecha;

        return $this;
    }

    /** Un número entero positivo (el RP, un sector). Acepta los puntos de miles que deja la planilla. */
    public function entero(string $clave, bool $requerido = false): self
    {
        $valor = str_replace(['.', ' '], '', Texto::limpio($this->valores[$clave] ?? ''));

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        if (preg_match('/^\d{1,9}$/', $valor) !== 1 || (int) $valor === 0) {
            $this->motivos[] = Motivo::invalido($clave, 'se espera un número entero');
            $this->normalizados[$clave] = null;

            return $this;
        }

        $this->normalizados[$clave] = (int) $valor;

        return $this;
    }

    /**
     * La oblea tal como vino (se conserva) y su identidad sin ceros a la izquierda en `{clave}_identidad`: 8, 10 dígitos
     * y sin ceros son la misma oblea (E1-IMP-04 crit. 2).
     */
    public function oblea(string $clave, bool $requerido = false): self
    {
        $valor = Texto::limpio($this->valores[$clave] ?? '');
        $this->normalizados["{$clave}_identidad"] = null;

        if ($valor === '') {
            return $this->vacio($clave, $requerido);
        }

        try {
            // Sin ceros no tiene un formato completo, pero es la misma oblea: se compara por su identidad.
            $this->normalizados["{$clave}_identidad"] = NumeroOblea::identidadDeLectura($valor);
            $this->normalizados[$clave] = $valor;
        } catch (FormatoObleaDesconocido) {
            $this->motivos[] = Motivo::invalido($clave, 'no es un número de oblea');
            $this->normalizados[$clave] = null;
        }

        return $this;
    }

    /** @param  list<string>  $claves  marcas Sí/No de las que tiene que haber exactamente una */
    public function unaMarcada(string $nombre, array $claves, bool $requerida = true): self
    {
        $marcadas = array_values(array_filter($claves, fn (string $clave): bool => ($this->normalizados[$clave] ?? null) === true));

        if (count($marcadas) > 1) {
            $this->motivos[] = Motivo::invalido($nombre, 'hay más de una marcada');
        } elseif ($marcadas === [] && $requerida) {
            $this->motivos[] = Motivo::faltaDato($nombre);
        }

        $this->normalizados[$nombre] = count($marcadas) === 1 ? $marcadas[0] : null;

        return $this;
    }

    public function idOrigen(string $clave): self
    {
        return $this->texto($clave, self::LARGO_ID_ORIGEN);
    }

    public function resultado(): ResultadoValidacion
    {
        return new ResultadoValidacion($this->normalizados, $this->motivos);
    }

    private function vacio(string $clave, bool $requerido): self
    {
        if ($requerido) {
            $this->motivos[] = Motivo::faltaDato($clave);
        }

        $this->normalizados[$clave] = null;

        return $this;
    }

    private function siNoInvalido(string $clave): null
    {
        $this->motivos[] = Motivo::invalido($clave, 'se espera Sí o No');

        return null;
    }
}
