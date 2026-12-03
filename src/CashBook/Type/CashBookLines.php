<?php declare(strict_types=1);

namespace Scrada\CashBook\Type;

use Scrada\CashBook\AddLines\CashBookLine;
use Scrada\Core\Type\Collection;
use Webmozart\Assert\Assert;

/** @extends Collection<CashBookLine> */
final readonly class CashBookLines extends Collection
{
    /** @param CashBookLine[] $items */
    protected function __construct(array $items = [])
    {
        Assert::notEmpty($items, 'Cash book lines must not be empty. Omit them instead.');
        Assert::allIsInstanceOf($items, CashBookLine::class);

        parent::__construct(array_values($items));
    }
}
