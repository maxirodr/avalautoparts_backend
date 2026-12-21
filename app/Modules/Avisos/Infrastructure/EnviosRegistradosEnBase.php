<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Contracts\EnvioRegistrado;
use App\Modules\Avisos\Contracts\EnviosRegistrados;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class EnviosRegistradosEnBase implements EnviosRegistrados
{
    public function sobre(SujetoDelAviso $sujeto): array
    {
        return array_values(AvisoDestinatario::query()
            ->with('aviso')
            ->whereNotNull('tramitador_id')
            ->whereHas('aviso', static fn (Builder $a): Builder => $a->where('sujeto_tipo', $sujeto->tipo)->where('sujeto_uuid', $sujeto->uuid))
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AvisoDestinatario $d): EnvioRegistrado => new EnvioRegistrado(
                asunto: $d->aviso->titulo,
                cuerpo: $d->aviso->cuerpo,
                email: (string) $d->email,
                estado: $d->estado->value,
                creadoAt: CarbonImmutable::instance($d->created_at),
                enviadoAt: $d->enviado_at === null ? null : CarbonImmutable::instance($d->enviado_at),
            ))->all());
    }
}
