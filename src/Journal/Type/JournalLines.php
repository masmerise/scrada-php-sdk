<?php declare(strict_types=1);

namespace Scrada\Journal\Type;

use Scrada\Core\Type\Collection;
use Scrada\Journal\AddLines\JournalLine;

/** @extends Collection<JournalLine> */
final readonly class JournalLines extends Collection {}
