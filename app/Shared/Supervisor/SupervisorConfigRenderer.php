<?php

declare(strict_types=1);

namespace App\Shared\Supervisor;

/**
 * Arma el .conf de Supervisord de un programa. Sin efectos: solo devuelve texto.
 */
final readonly class SupervisorConfigRenderer
{
    public function __construct(
        private string $programPrefix,
        private string $phpBinary,
        private string $artisanPath,
        private string $workingDirectory,
        private string $user,
        private string $logPath,
    ) {}

    public function programName(SupervisorProgram $program): string
    {
        return $this->programPrefix.'-'.$program->name;
    }

    public function render(SupervisorProgram $program): string
    {
        $name = $this->programName($program);
        $lines = [
            "[program:{$name}]",
            'process_name=%(program_name)s_%(process_num)02d',
            "command={$this->phpBinary} {$this->artisanPath} {$program->artisanCommand}",
            "directory={$this->workingDirectory}",
            "user={$this->user}",
            "numprocs={$program->numprocs}",
            'autostart=true',
            'autorestart=true',
            'stopasgroup=true',
            'killasgroup=true',
            "stopwaitsecs={$program->stopWaitSeconds}",
            'redirect_stderr=true',
            "stdout_logfile={$this->logPath}/supervisor-{$name}.log",
        ];

        return implode("\n", $lines)."\n";
    }
}
