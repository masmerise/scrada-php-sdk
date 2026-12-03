<?php declare(strict_types=1);

namespace Scrada\Journal\Type;

use Scrada\Core\Type\Collection;
use Scrada\Journal\AddLines\JournalLine;
use Scrada\Journal\Type\Primitive\LineType;
use Webmozart\Assert\Assert;

/** @extends Collection<JournalLine> */
final readonly class JournalLines extends Collection
{
    /** @param JournalLine[] $items */
    protected function __construct(array $items = [])
    {
        Assert::notEmpty($items, 'Journal lines must not be empty.');
        Assert::allIsInstanceOf($items, JournalLine::class);

        $lineTypes = array_unique(array_map(static fn (JournalLine $line) => $line->lineType->value, $items));
        Assert::count($lineTypes, 1, 'Do not combine miscellaneous and correction lines.');

        if (array_first($items)->lineType === LineType::Correction) {
            $remarks = array_unique(array_map(static fn (JournalLine $line) => $line->remark?->toString(), $items));
            Assert::count($remarks, 1, 'All correction lines must have the same remark.');
        }

        parent::__construct(array_values($items));
    }

    /** The sum of the line amounts (including VAT), rounded to cents. */
    public function total(): float
    {
        return round(array_sum(array_map(static fn (JournalLine $line) => $line->amount->toFloat(), $this->items)), 2);
    }
}
