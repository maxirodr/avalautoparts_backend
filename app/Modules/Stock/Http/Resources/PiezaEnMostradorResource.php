<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Resources;

use App\Modules\Stock\Domain\Models\MostradorPieza;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una pieza en la consulta del mostrador (§6.4): qué es, de qué vehículo, dónde está y en qué estado. Sin precio:
 * llega con la lista de precios y su permiso.
 *
 * @mixin MostradorPieza
 */
final class PiezaEnMostradorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->pieza_uuid,
            'nombre' => $this->nombre_pieza,
            'rp' => $this->rp,
            'oblea' => $this->oblea_numero,
            'codigo_historico' => $this->codigo_historico,
            'vehiculo' => [
                'marca' => $this->marca,
                'modelo' => $this->modelo,
                'version' => $this->version,
                'anio' => $this->anio,
                'combustible' => $this->combustible,
            ],
            // suelta, chasis o cabina (§6.4, D-307); `donde` = estructura cuando sigue puesta en una parte del vehículo partido.
            'grupo' => $this->grupo,
            'donde' => $this->donde,
            'ubicacion' => $this->etiqueta_ubicacion,
            'confirmacion' => $this->confirmacion,
            'con_documentacion' => $this->con_documentacion,
            'situacion' => $this->estado_pieza,
            'estado_conservacion' => $this->conservacion,
            'pendiente_de_habilitacion' => ! $this->habilitada,
            'paso_del_tramite' => $this->paso_tramite,
            'foto_url' => $this->urlDeLaFoto('archivos.show'),
            'foto_url_miniatura' => $this->urlDeLaFoto('archivos.thumb'),
            'foto_es_del_vehiculo' => $this->foto_es_del_caso,
        ];
    }

    private function urlDeLaFoto(string $ruta): ?string
    {
        return $this->foto_archivo_uuid === null ? null : route($ruta, $this->foto_archivo_uuid, absolute: false);
    }
}
