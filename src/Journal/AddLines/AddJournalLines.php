<?php declare(strict_types=1);

namespace Scrada\Journal\AddLines;

use Scrada\CashBook\AddLines\CashBookLine;
use Scrada\CashBook\Type\CashBookLines;
use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\Type\JournalLines;
use Scrada\Journal\Type\JournalPaymentMethods;
use Scrada\Journal\Type\Primitive\LineId;
use Webmozart\Assert\Assert;

use function Scrada\Core\Utility\transform;

final readonly class AddJournalLines
{
    private function __construct(
        /**
         * The transaction date.
         */
        public Date $date,

        /**
         * The lines to add to the journal.
         */
        public JournalLines $lines,

        /**
         * Optional ID of the last entered line (see the journal's `lastLineID`). When given, Scrada verifies it is indeed the last created line.
         */
        public ?LineId $lastJournalLineID = null,

        /**
         * How the daily receipts are paid. The sum must equal the sum of the lines.
         * Must be empty if the journal is not linked to a cash book; may be omitted if payment methods are booked as proposal.
         */
        public ?JournalPaymentMethods $paymentMethods = null,

        /**
         * Additional cash book transactions. Must be empty if the journal is not linked to a cash book.
         */
        public ?CashBookLines $cashBookTransactions = null,
    ) {}

    public static function parameters(
        Date $date,
        JournalLines $lines,
        ?LineId $lastJournalLineID = null,
        ?JournalPaymentMethods $paymentMethods = null,
        ?CashBookLines $cashBookTransactions = null,
    ): self {
        if ($paymentMethods !== null) {
            Assert::same($paymentMethods->total(), $lines->total(), 'The sum of the payment methods must equal the sum of the lines.');
        }

        return new self(
            date: $date,
            lines: $lines,
            lastJournalLineID: $lastJournalLineID,
            paymentMethods: $paymentMethods,
            cashBookTransactions: $cashBookTransactions,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'date' => $this->date->toString(),
            'lastJournalLineID' => $this->lastJournalLineID?->toString(),
            'lines' => array_map(
                static fn (JournalLine $line) => $line->toArray(),
                $this->lines->all(),
            ),
            'paymentMethods' => transform(
                $this->paymentMethods,
                static fn (JournalPaymentMethods $methods) => array_map(
                    static fn (JournalPaymentMethod $method) => $method->toArray(),
                    $methods->all(),
                ),
            ),
            'cashBookTransactions' => transform(
                $this->cashBookTransactions,
                static fn (CashBookLines $transactions) => array_map(
                    static fn (CashBookLine $line) => $line->toArray(),
                    $transactions->all(),
                ),
            ),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
