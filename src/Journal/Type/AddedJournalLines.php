<?php declare(strict_types=1);

namespace Scrada\Journal\Type;

use Scrada\CashBook\Type\CashBookLineIds;
use Scrada\Core\Failure\ScradaError;

final readonly class AddedJournalLines
{
    private function __construct(
        /**
         * The added journal line IDs. The last item is the last created line ID.
         */
        public JournalLineIds $journalLines,

        /**
         * The added cash book line IDs. The last item is the last created line ID.
         */
        public ?CashBookLineIds $cashBookLines,

        /**
         * Optional warning, e.g. the Scrada subscription is about to expire.
         */
        public ?ScradaError $message,
    ) {}

    public static function parameters(
        JournalLineIds $journalLines,
        ?CashBookLineIds $cashBookLines = null,
        ?ScradaError $message = null,
    ): self {
        return new self(
            journalLines: $journalLines,
            cashBookLines: $cashBookLines,
            message: $message,
        );
    }
}
