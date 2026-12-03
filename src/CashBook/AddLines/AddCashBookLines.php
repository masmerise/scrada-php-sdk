<?php declare(strict_types=1);

namespace Scrada\CashBook\AddLines;

use Scrada\CashBook\Type\CashBookLines;
use Scrada\CashBook\Type\Primitive\Balance;
use Scrada\Core\Type\Primitive\Date;
use Webmozart\Assert\Assert;

final readonly class AddCashBookLines
{
    private function __construct(
        /**
         * The transaction date.
         */
        public Date $date,

        /**
         * The current cash book balance (see CashBook::$currentBalance).
         */
        public Balance $startBalance,

        /**
         * The transaction lines to add to the cash book.
         */
        public CashBookLines $lines,

        /**
         * The cash book balance after the provided line transactions.
         */
        public Balance $endBalance,
    ) {}

    public static function parameters(
        Date $date,
        Balance $startBalance,
        CashBookLines $lines,
        Balance $endBalance,
    ): self {
        Assert::notEmpty($lines->all(), 'Lines must not be empty.');

        return new self(
            date: $date,
            startBalance: $startBalance,
            lines: $lines,
            endBalance: $endBalance,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'date' => $this->date->toString(),
            'startBalance' => $this->startBalance->toFloat(),
            'lines' => array_map(
                static fn (CashBookLine $line) => $line->toArray(),
                $this->lines->all(),
            ),
            'endBalance' => $this->endBalance->toFloat(),
        ];
    }
}
