<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Exceptions;

use LogicException;

/** Una pieza siempre sabe de qué auto salió (§6.4, invariante 3): su caso y su RP no se cambian. */
final class PiezaInmutableException extends LogicException {}
