<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Data\FormularioData;
use App\Modules\Casos\Application\Data\VehiculoData;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoVehiculo;
use App\Modules\Casos\Domain\Enums\Variante08;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** La ficha del vehículo (§6.1): el alta, completar un "por identificar" y corregir. */
final class FichaCasoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo_caso' => ['required', Rule::enum(TipoCaso::class)],
            'variante_08' => ['nullable', Rule::enum(Variante08::class)],
            'compania' => ['nullable', 'uuid'],
            'tramitador' => ['nullable', 'uuid'],
            'numero_siniestro' => ['nullable', 'string', 'max:40'],
            'vehiculo' => ['required', 'array'],
            'vehiculo.dominio' => ['nullable', 'required_without:vehiculo.numero_chasis', 'string', 'max:10', 'regex:/^[\pL\d\s.\-]+$/u'],
            'vehiculo.marca_id' => ['nullable', 'required_with:vehiculo.modelo_id', 'integer', 'exists:marcas,id'],
            'vehiculo.modelo_id' => ['nullable', 'integer', 'exists:modelos,id'],
            'vehiculo.submodelo' => ['nullable', 'string', 'max:80'],
            'vehiculo.anio' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'vehiculo.tipo_vehiculo' => ['nullable', Rule::enum(TipoVehiculo::class)],
            'vehiculo.combustible_id' => ['nullable', 'integer', 'exists:combustibles,id'],
            'vehiculo.tiene_gnc' => ['sometimes', 'boolean'],
            'vehiculo.color_id' => ['nullable', 'integer', 'exists:colores,id'],
            'vehiculo.marca_motor' => ['nullable', 'string', 'max:40'],
            'vehiculo.numero_motor' => ['nullable', 'string', 'max:40'],
            'vehiculo.marca_chasis' => ['nullable', 'string', 'max:40'],
            'vehiculo.numero_chasis' => ['nullable', 'string', 'max:40'],
            'formularios' => ['sometimes', 'array', 'max:2'],
            'formularios.*.parte' => ['required', 'distinct', Rule::enum(ParteFormulario::class)],
            'formularios.*.numero_formulario' => ['nullable', 'string', 'max:30'],
            'formularios.*.numero_control' => ['nullable', 'string', 'max:30'],
            'formularios.*.numero_certificado_baja' => ['nullable', 'string', 'max:30'],
            'formularios.*.numero_tramite' => ['nullable', 'string', 'max:30'],
            'formularios.*.fecha' => ['nullable', 'date_format:Y-m-d'],
            'piezas_pedidas' => ['sometimes', 'array', 'max:300'],
            'piezas_pedidas.*.pieza' => ['required', 'uuid', 'distinct'],
            'piezas_pedidas.*.recuperable' => ['required', 'boolean'],
            'retiro_provincia_id' => ['nullable', 'integer', 'exists:provincias,id'],
            'retiro_localidad' => ['nullable', 'string', 'max:80'],
            'datos_retiro' => ['nullable', 'string', 'max:2000'],
            'ubicacion_inicial' => ['nullable', 'uuid', Rule::exists('ubicaciones', 'uuid')->where('activo', true)],
            'comentario' => ['nullable', 'string', 'max:2000'],
            'borrador' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo_caso.required' => 'Elegí el tipo de caso.',
            'vehiculo.required' => 'Cargá los datos del vehículo.',
            'vehiculo.dominio.required_without' => 'Cargá el dominio o el número de chasis.',
            'vehiculo.marca_id.required_with' => 'Elegí la marca del modelo.',
            'piezas_pedidas.*.pieza.distinct' => 'Hay una pieza repetida.',
            'ubicacion_inicial.exists' => 'Elegí un lugar de la lista.',
        ];
    }

    public function datos(): FichaCasoData
    {
        /** @var array<string, mixed> $v */
        $v = (array) $this->validated('vehiculo');

        return new FichaCasoData(
            tipoCaso: TipoCaso::from((string) $this->validated('tipo_caso')),
            variante08: Variante08::tryFrom((string) $this->validated('variante_08')),
            companiaUuid: $this->texto($this->validated('compania')),
            tramitadorUuid: $this->texto($this->validated('tramitador')),
            numeroSiniestro: $this->texto($this->validated('numero_siniestro')),
            vehiculo: new VehiculoData(
                dominio: $this->texto($v['dominio'] ?? null),
                marcaId: $this->entero($v['marca_id'] ?? null),
                modeloId: $this->entero($v['modelo_id'] ?? null),
                submodelo: $this->texto($v['submodelo'] ?? null),
                anio: $this->entero($v['anio'] ?? null),
                tipoVehiculo: TipoVehiculo::tryFrom((string) ($v['tipo_vehiculo'] ?? '')),
                combustibleId: $this->entero($v['combustible_id'] ?? null),
                tieneGnc: (bool) ($v['tiene_gnc'] ?? false),
                colorId: $this->entero($v['color_id'] ?? null),
                marcaMotor: $this->texto($v['marca_motor'] ?? null),
                numeroMotor: $this->texto($v['numero_motor'] ?? null),
                marcaChasis: $this->texto($v['marca_chasis'] ?? null),
                numeroChasis: $this->texto($v['numero_chasis'] ?? null),
            ),
            formularios: array_values(array_map(fn (array $f): FormularioData => new FormularioData(
                parte: ParteFormulario::from((string) $f['parte']),
                numeroFormulario: $this->texto($f['numero_formulario'] ?? null),
                numeroControl: $this->texto($f['numero_control'] ?? null),
                numeroCertificadoBaja: $this->texto($f['numero_certificado_baja'] ?? null),
                numeroTramite: $this->texto($f['numero_tramite'] ?? null),
                fecha: $this->texto($f['fecha'] ?? null),
            ), (array) $this->validated('formularios', []))),
            piezasPedidas: array_values(array_map(static fn (array $p): PiezaPedidaData => new PiezaPedidaData(
                (string) $p['pieza'], (bool) $p['recuperable'],
            ), (array) $this->validated('piezas_pedidas', []))),
            retiroProvinciaId: $this->entero($this->validated('retiro_provincia_id')),
            retiroLocalidad: $this->texto($this->validated('retiro_localidad')),
            datosRetiro: $this->texto($this->validated('datos_retiro')),
            comentario: $this->texto($this->validated('comentario')),
            borradorClave: $this->texto($this->validated('borrador')),
            ubicacionInicialUuid: $this->texto($this->validated('ubicacion_inicial')),
        );
    }

    private function texto(mixed $valor): ?string
    {
        return is_scalar($valor) && trim((string) $valor) !== '' ? trim((string) $valor) : null;
    }

    private function entero(mixed $valor): ?int
    {
        return is_numeric($valor) ? (int) $valor : null;
    }
}
