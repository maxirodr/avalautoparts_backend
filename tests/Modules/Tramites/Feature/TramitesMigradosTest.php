<?php

declare(strict_types=1);

use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramiteEstadoHistorial;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Modules\Tramites\Events\TramiteCambioDePaso;
use App\Modules\Tramites\Events\TramiteEnviado;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Modules\Tramites\Events\TramiteRechazado;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
    Event::fake([TramiteEnviado::class, TramiteFinalizado::class, TramiteRechazado::class, TramiteCambioDePaso::class]);
    $this->registro = app(RegistroTramitesMigrados::class);
    $this->registrar = fn (int $casoId, string $estado, ?string $desde = null, string $tipo = 'baja_04d'): ?int => $this->registro
        ->registrar(casoConId($casoId, tipoCaso: $tipo)->id, $tipo, $estado, $desde, null);
});

it('el caso a mitad de trámite pasa con el estado en que estaba, desde cuándo y con el motivo de la migración', function (): void {
    $id = ($this->registrar)(1, RegistroTramitesMigrados::ARMANDO, '2026-03-10');
    $tramite = Tramite::query()->findOrFail($id);

    expect($tramite->estado)->toBe(TramiteEstado::Armando)
        ->and($tramite->semaforo->value)->toBe('rojo')
        ->and($tramite->estado_desde_at->setTimezone(CalendarioHabil::ZONA_HORARIA)->toDateString())->toBe('2026-03-10')
        ->and($tramite->enviado_at)->toBeNull()
        ->and($tramite->finalizado_at)->toBeNull()
        ->and(TramiteEstadoHistorial::query()->where('tramite_id', $id)->get(['estado_desde', 'estado_hacia', 'motivo'])->toArray())
        ->toBe([['estado_desde' => null, 'estado_hacia' => 'armando', 'motivo' => 'Migrado del sistema anterior']]);
});

it('el trámite enviado queda en blanco con la fecha de envío', function (): void {
    $tramite = Tramite::query()->findOrFail(($this->registrar)(1, RegistroTramitesMigrados::ENVIADO, '2026-05-02'));

    expect($tramite->semaforo->value)->toBe('blanco')
        ->and($tramite->enviado_at?->setTimezone(CalendarioHabil::ZONA_HORARIA)->toDateString())->toBe('2026-05-02')
        ->and($tramite->finalizado_at)->toBeNull();
});

it('el trámite finalizado queda en azul con su fecha de fin y el vencimiento de los 365 días', function (): void {
    $tramite = Tramite::query()->findOrFail(($this->registrar)(1, RegistroTramitesMigrados::FINALIZADO, '2026-01-15'));

    expect($tramite->semaforo->value)->toBe('azul')
        ->and($tramite->finalizado_at?->setTimezone(CalendarioHabil::ZONA_HORARIA)->toDateString())->toBe('2026-01-15')
        ->and($tramite->fecha_fin_tramite?->toDateString())->toBe('2026-01-15')
        ->and($tramite->plazo_dias_aplicado)->toBe(365)
        ->and($tramite->vence_tramite_at?->setTimezone(CalendarioHabil::ZONA_HORARIA)->toDateString())->toBe('2027-01-15');
});

it('sin la fecha, el estado corre desde hoy y el finalizado queda sin vencimiento', function (): void {
    CarbonImmutable::setTestNow('2026-12-30 12:00:00');
    $tramite = Tramite::query()->findOrFail(($this->registrar)(1, RegistroTramitesMigrados::FINALIZADO));

    expect($tramite->estado_desde_at->toDateTimeString())->toBe('2026-12-30 12:00:00')
        ->and($tramite->finalizado_at?->toDateTimeString())->toBe('2026-12-30 12:00:00')
        ->and($tramite->fecha_fin_tramite)->toBeNull()
        ->and($tramite->vence_tramite_at)->toBeNull()
        ->and($tramite->plazo_dias_aplicado)->toBeNull();
});

it('el IPV nace con la baja digital y el 04D con la física, como en el alta', function (): void {
    $ipv = Tramite::query()->findOrFail(($this->registrar)(1, RegistroTramitesMigrados::ARMANDO, tipo: 'ipv'));
    $fisica = Tramite::query()->findOrFail(($this->registrar)(2, RegistroTramitesMigrados::ARMANDO));

    expect($ipv->circuito->value)->toBe('digital_ipv')->and($fisica->circuito->value)->toBe('fisica_04d');
});

it('el 08, el 04C y el 04CAM no llevan trámite, como en el alta', function (string $tipo): void {
    expect(($this->registrar)(1, RegistroTramitesMigrados::ENVIADO, '2026-05-02', $tipo))->toBeNull()
        ->and(Tramite::query()->count())->toBe(0);
})->with(['formulario_08', 'baja_04c', 'baja_04cam']);

it('es idempotente por caso: si ya tiene trámite devuelve el mismo sin tocarlo', function (): void {
    $id = ($this->registrar)(1, RegistroTramitesMigrados::ARMANDO, '2026-03-10');
    $otraVez = ($this->registrar)(1, RegistroTramitesMigrados::FINALIZADO, '2026-04-01');

    expect($otraVez)->toBe($id)
        ->and(Tramite::query()->findOrFail($id)->estado)->toBe(TramiteEstado::Armando)
        ->and(Tramite::query()->count())->toBe(1)
        ->and(TramiteEstadoHistorial::query()->where('tramite_id', $id)->count())->toBe(1);
});

it('no avisa a nadie: ni correos ni los eventos de envío, aprobación o rechazo; solo reproyecta el mostrador', function (): void {
    ($this->registrar)(1, RegistroTramitesMigrados::ENVIADO, '2026-05-02');
    ($this->registrar)(2, RegistroTramitesMigrados::FINALIZADO, '2026-01-15');

    Event::assertNotDispatched(TramiteEnviado::class);
    Event::assertNotDispatched(TramiteFinalizado::class);
    Event::assertNotDispatched(TramiteRechazado::class);
    Event::assertDispatchedTimes(TramiteCambioDePaso::class, 2);
    Mail::assertNothingQueued();
    Mail::assertNothingSent();
});

it('no crea la lista de piezas: el sistema anterior no la trae', function (): void {
    ($this->registrar)(1, RegistroTramitesMigrados::FINALIZADO, '2026-01-15');

    expect(TramitePieza::query()->count())->toBe(0);
});

it('un estado que no es armando, enviado ni finalizado es un error de programación', function (string $estado): void {
    expect(fn () => ($this->registrar)(1, $estado))->toThrow(InvalidArgumentException::class)
        ->and(Tramite::query()->count())->toBe(0);
})->with(['rechazado', 'lista_congelada', 'Finalizado', '']);

it('una fecha que no es AAAA-MM-DD es un error de programación', function (): void {
    expect(fn () => ($this->registrar)(1, RegistroTramitesMigrados::ENVIADO, '10/03/2026'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => ($this->registrar)(1, RegistroTramitesMigrados::ENVIADO, '2026-02-30'))->toThrow(InvalidArgumentException::class);
});
