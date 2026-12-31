<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Rules;

use Carbon\CarbonImmutable;
use Closure;
use InvalidArgumentException;

/**
 * El tiempo de trabajo (§6.5, §8): los minutos que cuentan para decir que una orden «lleva demasiado tiempo esperando»
 * son los de la franja de trabajo de los días hábiles. La noche, el fin de semana y el feriado no corren: la orden
 * pedida a última hora no amanece demorada. La franja va en hora local (`HH:MM`); qué día es hábil lo dice quien la arma.
 */
final readonly class JornadaDeTrabajo
{
    private const string FORMATO = '/^([01]\d|2[0-3]):([0-5]\d)$/';

    private const int MINUTOS_POR_HORA = 60;

    private const int SEGUNDOS_POR_MINUTO = 60;

    /** Hasta dónde se mira hacia atrás buscando tiempo de trabajo: un año sin días hábiles no es un calendario real. */
    private const int DIAS_HACIA_ATRAS = 366;

    private int $abre;

    private int $cierra;

    /** @param  Closure(CarbonImmutable): bool  $esHabil  recibe el día en la zona horaria de la franja */
    public function __construct(
        string $desde,
        string $hasta,
        private string $zonaHoraria,
        private Closure $esHabil,
    ) {
        if (! self::valida($desde, $hasta)) {
            throw new InvalidArgumentException("La franja de trabajo [{$desde} a {$hasta}] no es válida: tiene que abrir antes de cerrar.");
        }

        $this->abre = (int) self::minutoDelDia($desde);
        $this->cierra = (int) self::minutoDelDia($hasta);
    }

    /** Dos horas `HH:MM` del mismo día, la primera antes que la segunda. */
    public static function valida(string $desde, string $hasta): bool
    {
        $abre = self::minutoDelDia($desde);
        $cierra = self::minutoDelDia($hasta);

        return $abre !== null && $cierra !== null && $abre < $cierra;
    }

    /**
     * El momento desde el cual, hasta `$ahora`, ya pasaron esos minutos de trabajo: lo que empezó en ese momento o
     * antes ya los esperó. Null si no hay tanto tiempo de trabajo hacia atrás.
     */
    public function hace(int $minutos, CarbonImmutable $ahora): ?CarbonImmutable
    {
        if ($minutos <= 0) {
            return $ahora;
        }

        $local = $ahora->setTimezone($this->zonaHoraria);
        $dia = $local->startOfDay();
        $faltan = $minutos * self::SEGUNDOS_POR_MINUTO;

        for ($vistos = 0; $vistos < self::DIAS_HACIA_ATRAS; $vistos++) {
            if (($this->esHabil)($dia)) {
                $abre = $dia->addMinutes($this->abre);
                $tope = $dia->addMinutes($this->cierra)->min($local);
                $trabajado = $tope->getTimestamp() - $abre->getTimestamp();

                if ($trabajado >= $faltan) {
                    return $tope->subSeconds($faltan)->setTimezone($ahora->getTimezone());
                }
                $faltan -= max(0, $trabajado);
            }

            $dia = $dia->subDay();
        }

        return null;
    }

    /** ¿Lo que empezó en `$desde` ya esperó esos minutos de trabajo al llegar `$ahora`? */
    public function pasaron(int $minutos, CarbonImmutable $desde, CarbonImmutable $ahora): bool
    {
        $limite = $this->hace($minutos, $ahora);

        return $limite !== null && $desde->lessThanOrEqualTo($limite);
    }

    private static function minutoDelDia(string $hora): ?int
    {
        return preg_match(self::FORMATO, $hora, $partes) === 1
            ? (int) $partes[1] * self::MINUTOS_POR_HORA + (int) $partes[2]
            : null;
    }
}
