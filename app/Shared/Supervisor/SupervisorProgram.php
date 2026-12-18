<?php

declare(strict_types=1);

namespace App\Shared\Supervisor;

final readonly class SupervisorProgram
{
    public function __construct(
        public string $name,
        public string $artisanCommand,
        public int $numprocs,
        public int $stopWaitSeconds,
    ) {}
}
