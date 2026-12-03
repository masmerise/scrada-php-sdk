<?php declare(strict_types=1);

namespace Scrada\CashBook;

use Scrada\Authentication\Failure\CouldNotAuthenticate;
use Scrada\CashBook\AddLines\AddCashBookLines;
use Scrada\CashBook\AddLines\Failure\CouldNotAddCashBookLines;
use Scrada\CashBook\AddLines\Request\AddCashBookLinesRequest;
use Scrada\CashBook\All\Failure\CouldNotGetAllCashBooks;
use Scrada\CashBook\All\Request\GetAllCashBooksRequest;
use Scrada\CashBook\Type\CashBookLineIds;
use Scrada\CashBook\Type\CashBooks;
use Scrada\CashBook\Type\Mapping\MapsCashBooks;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\CashBook\Type\Primitive\LineId;
use Scrada\CashBook\Update\Failure\CouldNotUpdateCashBook;
use Scrada\CashBook\Update\Request\UpdateCashBookRequest;
use Scrada\CashBook\Update\UpdateCashBook;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Failure\UnknownException;
use Scrada\Core\Failure\ValidationException;
use Scrada\Core\Http\ScradaResource;
use Scrada\RateLimiting\Failure\Throttled;

/** @internal */
final readonly class CashBookResource extends ScradaResource
{
    use MapsCashBooks;

    /**
     * Add new transaction lines to a cash book.
     *
     * To obtain the current (start) balance, get the cash book (see `all()`) and use its `currentBalance`.
     *
     * @param CompanyId $companyId The company ID.
     * @param CashBookId $cashBookId The cash book ID.
     * @param AddCashBookLines $data The lines to add.
     *
     * @return CashBookLineIds The added line IDs.
     *
     * @throws CouldNotAddCashBookLines
     * @throws CouldNotAuthenticate
     * @throws Throttled
     * @throws UnknownException
     * @throws ValidationException
     */
    public function addLines(CompanyId $companyId, CashBookId $cashBookId, AddCashBookLines $data): CashBookLineIds
    {
        /** @var string[] $lineIds */
        $lineIds = $this->send(
            request: new AddCashBookLinesRequest($companyId, $cashBookId, $data),
            onFailure: CouldNotAddCashBookLines::class,
        );

        return CashBookLineIds::of(
            array_map(LineId::fromString(?), $lineIds),
        );
    }

    /**
     * Get all cash books belonging to this company.
     *
     * @param CompanyId $companyId The company ID.
     *
     * @return CashBooks
     *
     * @throws CouldNotAuthenticate
     * @throws Throttled
     * @throws UnknownException
     * @throws ValidationException
     */
    public function all(CompanyId $companyId): CashBooks
    {
        $cashBooks = $this->send(
            request: new GetAllCashBooksRequest($companyId),
            onFailure: CouldNotGetAllCashBooks::class,
        );

        return CashBooks::of(
            array_map($this->toCashBook(...), $cashBooks)
        );
    }

    /**
     * Update an existing cash book.
     *
     * If a property of the cash book is set null or a property is missing then the system assumes that this property must keep its original value.
     * Only in case of property endDate, if this property is missing or has has value null, the system assumes that it has value null.
     *
     * @param CompanyId $companyId The company ID.
     * @param CashBookId $cashBookId The cash book ID.
     * @param UpdateCashBook $data The cash book data.
     *
     * @throws CouldNotAuthenticate
     * @throws CouldNotUpdateCashBook
     * @throws Throttled
     * @throws UnknownException
     * @throws ValidationException
     */
    public function update(CompanyId $companyId, CashBookId $cashBookId, UpdateCashBook $data): true
    {
        $this->send(
            request: new UpdateCashBookRequest($companyId, $cashBookId, $data),
            onFailure: CouldNotUpdateCashBook::class,
        );

        return true;
    }
}
