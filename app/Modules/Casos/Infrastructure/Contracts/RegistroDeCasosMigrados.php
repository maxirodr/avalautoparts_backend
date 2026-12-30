<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Data\FormularioData;
use App\Modules\Casos\Application\Data\VehiculoData;
use App\Modules\Casos\Application\Services\FichaDelCaso;
use App\Modules\Casos\Application\Services\RpDelCaso;
use App\Modules\Casos\Contracts\CasoMigrado;
use App\Modules\Casos\Contracts\CasoMigradoRegistrado;
use App\Modules\Casos\Contracts\RegistroCasosMigrados;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoVehiculo;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\ValueObjects\Dominio;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * El alta de un caso del sistema actual (E1-IMP-03; modelo de datos §16.1) con su RP tal cual. La ficha la escribe
 * `FichaDelCaso`, con las mismas reglas que el alta de administración; lo distinto es el RP, el estado de origen y
 * que no se publica `CasoRegistrado` (nadie se entera ni se abre un trámite).
 */
final readonly class RegistroDeCasosMigrados implements RegistroCasosMigrados
{
    public const string MOTIVO_COMPLICADO = 'Marcado como complicado en el sistema anterior.';

    public const string MOTIVO_ALTA = 'Cargado del sistema anterior.';

    /** Largo de cada columna de texto corto de la ficha, para avisar en la fila en vez de cortar el dato. */
    private const array LARGOS = [
        'numeroSiniestro' => ['el número de siniestro', 40],
        'numeroFormulario04d' => ['el número de formulario', 30],
        'submodelo' => ['el submodelo', 80],
        'marcaMotor' => ['la marca del motor', 40],
        'numeroMotor' => ['el número de motor', 40],
        'marcaChasis' => ['la marca del chasis', 40],
        'numeroChasis' => ['el número de chasis', 40],
        'retiroLocalidad' => ['la localidad de retiro', 80],
    ];

    public function __construct(
        private FichaDelCaso $ficha,
        private Secuencias $secuencias,
    ) {}

    public function registrar(CasoMigrado $caso, ?int $actorId): CasoMigradoRegistrado
    {
        return DB::transaction(function () use ($caso, $actorId): CasoMigradoRegistrado {
            $existente = Caso::query()->where('rp', $caso->rp)->value('id');

            if ($existente !== null) {
                return new CasoMigradoRegistrado((int) $existente, creado: false);
            }

            $ficha = $this->ficha($caso);
            $fechaAlta = self::fecha($caso->fechaAlta, 'de alta') ?? RpDelCaso::hoy();
            $historicoAt = self::fecha($caso->historicoAt, 'de histórico');
            $estado = $historicoAt === null ? CasoEstado::Activo : CasoEstado::Historico;

            $nuevo = new Caso([
                'rp' => $caso->rp,
                'tipo_caso' => $ficha->tipoCaso,
                'estado' => $estado,
                'estado_desde_at' => $historicoAt ?? $fechaAlta,
                'historico_at' => $historicoAt,
                'estado_pago' => EstadoPago::SeAdeuda,
                'clasificacion_normativa' => 'art_20_bis',
                'fecha_alta' => $fechaAlta,
                'complicado' => $caso->complicado,
                'complicado_at' => $caso->complicado ? now() : null,
                'complicado_motivo' => $caso->complicado ? self::MOTIVO_COMPLICADO : null,
                'created_by' => $actorId,
            ]);

            $this->ficha->aplicar($nuevo, $ficha, $actorId, conPiezas: false);

            CasoEstadoHistorial::query()->create([
                'caso_id' => $nuevo->id, 'estado_desde' => null, 'estado_hacia' => $estado, 'motivo' => self::MOTIVO_ALTA, 'created_by' => $actorId,
            ]);

            if ($caso->rp >= $this->secuencias->proximo(RpDelCaso::SECUENCIA)) {
                $this->secuencias->continuarDesde(RpDelCaso::SECUENCIA, $caso->rp + 1);
            }

            return new CasoMigradoRegistrado($nuevo->id, creado: true);
        });
    }

    private function ficha(CasoMigrado $caso): FichaCasoData
    {
        if ($caso->rp < 1) {
            throw new ReglaDeNegocioException('caso_rp_invalido', "El RP {$caso->rp} no es un número válido.");
        }

        $tipo = TipoCaso::tryFrom($caso->tipoCaso)
            ?? throw new ReglaDeNegocioException('caso_tipo_invalido', 'El tipo de caso no es 04D, IPV, 04C, 04CAM ni 08.');

        $variante = $caso->variante08 === null ? null : (Variante08::tryFrom($caso->variante08)
            ?? throw new ReglaDeNegocioException('caso_variante_invalida', 'La variante del 08 no es recupero de robo ni pago por diferencia.'));

        $tipoVehiculo = $caso->tipoVehiculo === null ? null : (TipoVehiculo::tryFrom($caso->tipoVehiculo)
            ?? throw new ReglaDeNegocioException('caso_tipo_vehiculo_invalido', 'El tipo de vehículo no es auto, camioneta ni camión.'));

        $this->validarLargos($caso);

        return new FichaCasoData(
            tipoCaso: $tipo,
            variante08: $variante,
            companiaUuid: $this->companiaUuid($caso->companiaId),
            tramitadorUuid: null,
            numeroSiniestro: $caso->numeroSiniestro,
            vehiculo: new VehiculoData(
                dominio: self::dominio($caso->dominio),
                marcaId: $this->marca($caso->marcaId),
                modeloId: $caso->modeloId,
                submodelo: $caso->submodelo,
                anio: null,
                tipoVehiculo: $tipoVehiculo,
                combustibleId: null,
                tieneGnc: false,
                colorId: null,
                marcaMotor: $caso->marcaMotor,
                numeroMotor: $caso->numeroMotor,
                marcaChasis: $caso->marcaChasis,
                numeroChasis: $caso->numeroChasis,
            ),
            formularios: self::formularios($tipo, $caso->numeroFormulario04d),
            piezasPedidas: [],
            retiroProvinciaId: null,
            retiroLocalidad: $caso->retiroLocalidad,
            datosRetiro: $caso->datosRetiro,
            comentario: $caso->comentario,
        );
    }

    private function validarLargos(CasoMigrado $caso): void
    {
        foreach (self::LARGOS as $campo => [$que, $maximo]) {
            $valor = $caso->{$campo};

            if (is_string($valor) && mb_strlen($valor) > $maximo) {
                throw new ReglaDeNegocioException('caso_dato_muy_largo', ucfirst($que)." tiene más de {$maximo} caracteres.");
            }
        }
    }

    private function companiaUuid(?int $companiaId): ?string
    {
        if ($companiaId === null) {
            return null;
        }

        $uuid = Compania::query()->whereKey($companiaId)->value('uuid');

        return is_string($uuid) ? $uuid
            : throw new ReglaDeNegocioException('caso_compania_invalida', 'La compañía no está en la lista.');
    }

    private function marca(?int $marcaId): ?int
    {
        if ($marcaId !== null && ! Marca::query()->whereKey($marcaId)->exists()) {
            throw new ReglaDeNegocioException('caso_marca_inexistente', 'La marca no está en la lista.');
        }

        return $marcaId;
    }

    private static function dominio(?string $dominio): ?string
    {
        $normalizado = Dominio::normalizar($dominio);

        if ($normalizado !== null && ! Dominio::esValido($normalizado)) {
            throw new ReglaDeNegocioException('dominio_invalido', 'El dominio tiene que tener solo letras y números, hasta 10.');
        }

        return $normalizado;
    }

    /**
     * El n.º del formulario de baja va al formulario que corresponde al tipo de caso, como en el alta: en el 04D es
     * el 04D; en el 04CAM, el del chasis (el del motor es otro). Un 08 con formulario lo rechaza la ficha.
     *
     * @return list<FormularioData>
     */
    private static function formularios(TipoCaso $tipo, ?string $numero): array
    {
        $numero = $numero === null ? '' : trim($numero);

        if ($numero === '') {
            return [];
        }

        $parte = $tipo->partesDeFormulario()[0] ?? ParteFormulario::Vehiculo;

        return [new FormularioData($parte, $numero, null, null, null, null)];
    }

    private static function fecha(?string $valor, string $cual): ?Carbon
    {
        if ($valor === null) {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $partes) !== 1 || ! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new ReglaDeNegocioException('caso_fecha_invalida', "La fecha {$cual} no es una fecha válida (AAAA-MM-DD).");
        }

        return Carbon::parse($valor);
    }
}
