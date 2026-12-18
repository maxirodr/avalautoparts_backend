<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\ConfiguracionTramitador;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\TramitadorDeCompania;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * A quién le llega cada aviso de una compañía (§6.1): se guarda la grilla entera (tramitador × aviso),
 * como la matriz de permisos. Solo tramitadores de esa compañía y avisos que tienen texto armado.
 */
final readonly class GuardarAvisosDeCompaniaAction
{
    public function __construct(private DirectorioTramitadores $directorio) {}

    /** @param  array<int, list<string>>  $avisosPorTramitador  tramitador_id => tipos de aviso */
    public function execute(int $companiaId, array $avisosPorTramitador, Actor $actor): void
    {
        $propios = array_map(fn (TramitadorDeCompania $t): int => $t->id, $this->directorio->tramitadoresDe($companiaId));
        $ajenos = array_diff(array_keys($avisosPorTramitador), $propios);
        if ($ajenos !== []) {
            throw new ReglaDeNegocioException('tramitador_de_otra_compania', 'Alguno de los tramitadores elegidos no es de esta compañía.');
        }

        $tipos = array_values(array_unique(array_merge([], ...array_values($avisosPorTramitador))));
        $conTexto = PlantillaAviso::query()->where('canal', Canal::Email)->whereIn('tipo_aviso', $tipos)->pluck('tipo_aviso')->all();
        if (array_diff($tipos, $conTexto) !== []) {
            throw new ReglaDeNegocioException('aviso_sin_texto', 'Alguno de los avisos elegidos no tiene un texto cargado.');
        }

        DB::transaction(function () use ($companiaId, $avisosPorTramitador, $actor): void {
            ConfiguracionTramitador::query()->where('compania_id', $companiaId)->delete();

            $filas = [];
            foreach ($avisosPorTramitador as $tramitadorId => $tiposDelTramitador) {
                foreach (array_unique($tiposDelTramitador) as $tipo) {
                    $filas[] = ['compania_id' => $companiaId, 'tramitador_id' => $tramitadorId, 'tipo_aviso' => $tipo, 'created_by' => $actor->userId(), 'created_at' => now()];
                }
            }

            ConfiguracionTramitador::query()->insert($filas);
        });
    }
}
