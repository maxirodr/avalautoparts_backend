<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Shared\Supervisor\SupervisorConfigRenderer;
use App\Shared\Supervisor\SupervisorProgram;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\ExecutableFinder;

final class SupervisorSyncCommand extends Command
{
    protected $signature = 'supervisor:sync {--no-reload : Solo escribe los .conf, sin llamar a supervisorctl}';

    protected $description = 'Genera los .conf de Supervisord (workers de colas y scheduler) y recarga Supervisord';

    public function handle(Filesystem $files): int
    {
        $directory = (string) config('supervisor.config_path');
        $prefix = (string) config('supervisor.program_prefix');
        $renderer = $this->renderer($prefix);

        $files->ensureDirectoryExists($directory);
        $written = [];

        foreach ($this->programs() as $program) {
            $path = $directory.DIRECTORY_SEPARATOR.$renderer->programName($program).'.conf';
            $files->put($path, $renderer->render($program));
            $written[] = $path;
            $this->components->info("Escrito {$path}");
        }

        $this->removeStaleConfigs($files, $directory, $prefix, $written);

        return $this->option('no-reload') === true ? self::SUCCESS : $this->reloadSupervisor();
    }

    private function renderer(string $prefix): SupervisorConfigRenderer
    {
        return new SupervisorConfigRenderer(
            programPrefix: $prefix,
            phpBinary: (string) config('supervisor.php_binary'),
            artisanPath: base_path('artisan'),
            workingDirectory: base_path(),
            user: (string) config('supervisor.user'),
            logPath: (string) config('supervisor.log_path'),
        );
    }

    /**
     * @return list<SupervisorProgram>
     */
    private function programs(): array
    {
        /** @var array<string, array{command: string, numprocs: int, stopwaitsecs: int}> $programs */
        $programs = config('supervisor.programs');
        $result = [];

        foreach ($programs as $name => $program) {
            $result[] = new SupervisorProgram($name, $program['command'], $program['numprocs'], $program['stopwaitsecs']);
        }

        return $result;
    }

    /**
     * Borra los .conf de este sistema que ya no corresponden a ningún programa configurado.
     *
     * @param  list<string>  $written
     */
    private function removeStaleConfigs(Filesystem $files, string $directory, string $prefix, array $written): void
    {
        foreach ($files->glob($directory.DIRECTORY_SEPARATOR.$prefix.'-*.conf') as $existing) {
            if (! in_array($existing, $written, true)) {
                $files->delete($existing);
                $this->components->warn("Borrado {$existing} (programa ya no configurado)");
            }
        }
    }

    private function reloadSupervisor(): int
    {
        $binary = config('supervisor.supervisorctl') ?: (new ExecutableFinder)->find('supervisorctl');

        if (! is_string($binary) || $binary === '') {
            $this->components->warn('supervisorctl no está disponible: se escribieron los .conf pero no se recargó Supervisord.');

            return self::SUCCESS;
        }

        foreach (['reread', 'update'] as $action) {
            $result = Process::run([$binary, $action]);

            if ($result->failed()) {
                $this->components->error("supervisorctl {$action} falló: ".trim($result->errorOutput().$result->output()));

                return self::FAILURE;
            }
        }

        $this->components->info('Supervisord recargado (reread + update).');

        return self::SUCCESS;
    }
}
