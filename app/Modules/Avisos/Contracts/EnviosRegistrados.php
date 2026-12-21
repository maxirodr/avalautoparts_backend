<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/** Qué se le avisó a los tramitadores sobre algo (§6.1: "queda registrado qué se avisó, a quién y cuándo"). */
interface EnviosRegistrados
{
    /** @return list<EnvioRegistrado> el más nuevo primero */
    public function sobre(SujetoDelAviso $sujeto): array;
}
