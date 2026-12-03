<?php declare(strict_types=1);

namespace Scrada\CashBook\Type;

use Scrada\CashBook\AddLines\CashBookLine;
use Scrada\Core\Type\Collection;

/** @extends Collection<CashBookLine> */
final readonly class CashBookLines extends Collection {}
