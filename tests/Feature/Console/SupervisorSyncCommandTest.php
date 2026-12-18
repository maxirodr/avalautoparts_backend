<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function (): void {
    $this->confDir = storage_path('framework/testing/supervisor-'.uniqid());
    config([
        'supervisor.config_path' => $this->confDir,
        'supervisor.program_prefix' => 'aval',
        'supervisor.user' => 'deploy',
        'supervisor.php_binary' => '/usr/bin/php8.3',
    ]);
});

afterEach(function (): void {
    File::deleteDirectory($this->confDir);
});

it('genera un .conf por cola de la arquitectura (mail aparte) y otro para schedule:work', function (): void {
    $this->artisan('supervisor:sync', ['--no-reload' => true])->assertSuccessful();

    $default = File::get($this->confDir.'/aval-queue-default.conf');
    $mail = File::get($this->confDir.'/aval-queue-mail.conf');
    $scheduler = File::get($this->confDir.'/aval-scheduler.conf');

    expect($default)->toContain('[program:aval-queue-default]')
        ->toContain('/usr/bin/php8.3 '.base_path('artisan').' queue:work --queue=default')
        ->toContain('user=deploy')
        ->toContain('autorestart=true')
        ->and($mail)->toContain('queue:work --queue=mail')->toContain('numprocs=1')
        ->and($scheduler)->toContain('schedule:work')->not->toContain('schedule:run');
});

it('borra los .conf propios que ya no están configurados y no toca los ajenos', function (): void {
    File::ensureDirectoryExists($this->confDir);
    File::put($this->confDir.'/aval-programa-viejo.conf', '[program:aval-programa-viejo]');
    File::put($this->confDir.'/otro-sistema.conf', '[program:otro]');

    $this->artisan('supervisor:sync', ['--no-reload' => true])->assertSuccessful();

    expect(File::exists($this->confDir.'/aval-programa-viejo.conf'))->toBeFalse()
        ->and(File::exists($this->confDir.'/otro-sistema.conf'))->toBeTrue();
});

it('recarga Supervisord con reread y update cuando supervisorctl existe', function (): void {
    config(['supervisor.supervisorctl' => '/usr/bin/supervisorctl']);
    Process::fake();

    $this->artisan('supervisor:sync')->assertSuccessful();

    Process::assertRanTimes(fn ($process): bool => $process->command === ['/usr/bin/supervisorctl', 'reread'], 1);
    Process::assertRanTimes(fn ($process): bool => $process->command === ['/usr/bin/supervisorctl', 'update'], 1);
});

it('falla y lo dice si supervisorctl falla', function (): void {
    config(['supervisor.supervisorctl' => '/usr/bin/supervisorctl']);
    Process::fake(['*' => Process::result(errorOutput: 'unix:///var/run/supervisor.sock no such file', exitCode: 2)]);

    $this->artisan('supervisor:sync')
        ->expectsOutputToContain('no such file')
        ->assertFailed();
});

it('sin supervisorctl escribe los .conf y avisa que no recargó', function (): void {
    config(['supervisor.supervisorctl' => null]);
    Process::fake();

    $this->artisan('supervisor:sync')
        ->expectsOutputToContain('supervisorctl no está disponible')
        ->assertSuccessful();

    expect(File::exists($this->confDir.'/aval-scheduler.conf'))->toBeTrue();
});

it('registra un programa por cada cola de docs/arquitectura.md §8', function (string $queue): void {
    $this->artisan('supervisor:sync', ['--no-reload' => true])->assertSuccessful();

    expect(File::get($this->confDir."/aval-queue-{$queue}.conf"))->toContain("queue:work --queue={$queue}");
})->with(['default', 'proyecciones', 'avisos', 'mail', 'facturacion', 'importacion', 'archivos']);

it('corre la cola de ARCA y la de mail con un solo proceso', function (string $queue): void {
    $this->artisan('supervisor:sync', ['--no-reload' => true])->assertSuccessful();

    expect(File::get($this->confDir."/aval-queue-{$queue}.conf"))->toContain('numprocs=1');
})->with(['facturacion', 'mail']);
