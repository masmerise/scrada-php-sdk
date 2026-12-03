<?php declare(strict_types=1);

namespace Scrada\Journal\Type\Mapping;

use Scrada\CashBook\Type\CashBookLineIds;
use Scrada\CashBook\Type\Primitive\LineId as CashBookLineId;
use Scrada\Journal\Type\AddedJournalLines;
use Scrada\Journal\Type\JournalLineIds;
use Scrada\Journal\Type\Primitive\LineId;

use function Scrada\Core\Utility\transform;

/** @internal */
trait MapsAddedJournalLines
{
    /**
     * @param array{
     *     journalLines: string[],
     *     cashBookLines: ?string[],
     *     message: ?array{errorCode: int, defaultFormat: string, innerErrors: array},
     * } $result
     */
    private function toAddedJournalLines(array $result): AddedJournalLines
    {
        return AddedJournalLines::parameters(
            journalLines: JournalLineIds::of(array_map(LineId::fromString(?), $result['journalLines'])),
            cashBookLines: transform(
                $result['cashBookLines'] ?? null,
                static fn (array $ids) => CashBookLineIds::of(array_map(CashBookLineId::fromString(?), $ids)),
            ),
            message: transform($result['message'] ?? null, $this->toScradaError(...)),
        );
    }
}
