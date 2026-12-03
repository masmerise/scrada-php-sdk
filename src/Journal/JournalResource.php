<?php declare(strict_types=1);

namespace Scrada\Journal;

use Scrada\Authentication\Failure\CouldNotAuthenticate;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Failure\UnknownException;
use Scrada\Core\Failure\ValidationException;
use Scrada\Core\Http\ScradaResource;
use Scrada\Journal\AddLines\AddJournalLines;
use Scrada\Journal\AddLines\Failure\CouldNotAddJournalLines;
use Scrada\Journal\AddLines\Request\AddJournalLinesRequest;
use Scrada\Journal\Type\AddedJournalLines;
use Scrada\Journal\Type\Mapping\MapsAddedJournalLines;
use Scrada\Journal\Type\Primitive\JournalId;
use Scrada\RateLimiting\Failure\Throttled;

/** @internal */
final readonly class JournalResource extends ScradaResource
{
    use MapsAddedJournalLines;

    /**
     * Add new transaction lines to a journal (daily receipts book).
     *
     * The rules defined on a VAT category or payment method in Scrada also apply to the API,
     * e.g. if a payment method must be positive, a negative amount results in an error.
     * In case of a correction, all lines must be of type Correction and share the same remark.
     *
     * @param CompanyId $companyId The company ID.
     * @param JournalId $journalId The journal ID.
     * @param AddJournalLines $data The lines to add.
     *
     * @return AddedJournalLines The added journal and cash book line IDs, with an optional warning.
     *
     * @throws CouldNotAddJournalLines
     * @throws CouldNotAuthenticate
     * @throws Throttled
     * @throws UnknownException
     * @throws ValidationException
     */
    public function addLines(CompanyId $companyId, JournalId $journalId, AddJournalLines $data): AddedJournalLines
    {
        $result = $this->send(
            request: new AddJournalLinesRequest($companyId, $journalId, $data),
            onFailure: CouldNotAddJournalLines::class,
        );

        return $this->toAddedJournalLines($result);
    }
}
