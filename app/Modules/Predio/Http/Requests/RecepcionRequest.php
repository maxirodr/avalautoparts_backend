<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Modules\Predio\Application\Data\DiferenciaMarcada;
use App\Modules\Predio\Application\Data\NuevaRecepcion;
use App\Modules\Predio\Domain\Enums\TipoDiferencia;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

final class RecepcionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'caso_uuid' => ['required', 'uuid'],
            'sector_uuid' => ['required', 'uuid'],
            'recibida_at' => ['nullable', 'date'],
            'comentario' => ['nullable', 'string', 'max:2000'],
            'diferencias' => ['sometimes', 'array', 'max:300'],
            'diferencias.*.pieza_uuid' => ['required', 'uuid'],
            'diferencias.*.tipo' => ['required', Rule::enum(TipoDiferencia::class)],
            'diferencias.*.cantidad' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'diferencias.*.quedan' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'diferencias.*.comentario' => ['nullable', 'string', 'max:200'],
            'piezas_confirmadas' => ['sometimes', 'array', 'max:300'],
            'piezas_confirmadas.*' => ['uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'caso_uuid.required' => 'Buscá primero el vehículo.',
            'sector_uuid.required' => 'Elegí dónde queda el vehículo.',
            'comentario.max' => 'El comentario es demasiado largo.',
        ];
    }

    /** @return list<DiferenciaMarcada> una por pieza y tipo: la repetida pisa a la anterior */
    private function diferencias(): array
    {
        /** @var list<array{pieza_uuid: string, tipo: string, cantidad?: int|string, quedan?: int|string, comentario?: string|null}> $filas */
        $filas = array_values((array) $this->input('diferencias', []));

        return array_values((new Collection($filas))
            ->map(fn (array $fila): DiferenciaMarcada => new DiferenciaMarcada(
                piezaUuid: mb_strtolower($fila['pieza_uuid']),
                tipo: TipoDiferencia::from($fila['tipo']),
                cantidad: (int) ($fila['cantidad'] ?? 1),
                quedan: (int) ($fila['quedan'] ?? 0),
                comentario: $fila['comentario'] ?? null,
            ))
            ->keyBy(fn (DiferenciaMarcada $d): string => $d->piezaUuid.$d->tipo->value)
            ->all());
    }

    public function toData(): NuevaRecepcion
    {
        return new NuevaRecepcion(
            uuid: $this->string('uuid')->lower()->toString(),
            casoUuid: $this->string('caso_uuid')->lower()->toString(),
            sectorUuid: $this->string('sector_uuid')->lower()->toString(),
            recibidaAt: $this->filled('recibida_at')
                ? CarbonImmutable::parse($this->string('recibida_at')->toString())->setTimezone((string) config('app.timezone'))
                : null,
            comentario: $this->filled('comentario') ? $this->string('comentario')->toString() : null,
            diferencias: $this->diferencias(),
            piezasConfirmadas: array_values(array_map(
                fn (mixed $uuid): string => mb_strtolower((string) $uuid),
                (array) $this->input('piezas_confirmadas', []),
            )),
        );
    }
}
