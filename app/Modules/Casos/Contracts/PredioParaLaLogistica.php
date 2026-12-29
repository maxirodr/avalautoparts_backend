<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Lo que la pantalla de logística (§6.1, E1-CAS-16) necesita del predio: si cada vehículo está apto y los lugares
 * libres de cada predio. Lo implementa Predio: Casos no depende de él.
 */
interface PredioParaLaLogistica
{
    /**
     * Si cada vehículo ya se puede desarmar y, si no, por qué: el mismo veredicto que ve el receptor (§6.2).
     * Todo en lote: las mismas consultas con dos casos que con cien.
     *
     * @param  list<int>  $casoIds  casos que existen
     * @return array<int, array{apto: bool, motivo: string|null}> por caso_id
     */
    public function aptitudes(array $casoIds): array;

    /**
     * Los predios activos, en el orden del cliente, con su tope y lo que queda libre.
     *
     * @return list<array{uuid: string, nombre: string, tope: int, ocupados: int, libres: int}>
     */
    public function lugaresLibres(): array;
}
