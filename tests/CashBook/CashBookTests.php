<?php declare(strict_types=1);

namespace Scrada\Tests\CashBook;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Scrada\CashBook\AddLines\AddCashBookLines;
use Scrada\CashBook\AddLines\CashBookLine;
use Scrada\CashBook\Create\CreateCashBook;
use Scrada\CashBook\Type\CashBook;
use Scrada\CashBook\Type\CashBookLines;
use Scrada\CashBook\Type\Primitive\Amount;
use Scrada\CashBook\Type\Primitive\Balance;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\CashBook\Type\Primitive\CodaFormat;
use Scrada\CashBook\Type\Primitive\CodaGenerationDayOfWeek;
use Scrada\CashBook\Type\Primitive\CodaGenerationPeriod;
use Scrada\CashBook\Type\Primitive\LineId;
use Scrada\CashBook\Type\Primitive\Name;
use Scrada\CashBook\Type\Primitive\Remark;
use Scrada\CashBook\Update\UpdateCashBook;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\Type\Primitive\JournalId;
use Scrada\Tests\ScradaTest;

/** @mixin ScradaTest */
trait CashBookTests
{
    #[Group('cashBook')]
    #[Test]
    public function get_all_cash_books(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);

        // Act
        $cashBooks = $this->scrada->cashBook->all($companyId);

        // Assert
        $this->assertContainsOnlyInstancesOf(CashBook::class, $cashBooks);
    }

    #[Group('cashBook')]
    #[Test]
    public function get_cash_book(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);
        $cashBookId = CashBookId::fromString($_ENV['CASH_BOOK_ID']);

        // Act
        $cashBook = $this->scrada->cashBook->get($companyId, $cashBookId);

        // Assert
        $this->assertSame($cashBookId->toString(), $cashBook->id->toString());
    }

    #[Group('cashBook')]
    #[Test]
    public function create_cash_book(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);

        $data = CreateCashBook::parameters(
            name: Name::fromString('Scrada PHP SDK (created)'),
            startDate: Date::fromString('2020-01-01'),
            active: false,
            endDate: Date::fromString('2020-12-31'),
            startBalance: Balance::zero(),
            codaFileType: CodaFormat::OnlyLines,
            codaGenerationPeriodType: CodaGenerationPeriod::EveryWeek,
            codaGenerationStartWeekDay: CodaGenerationDayOfWeek::Monday,
        );

        // Act
        $cashBookId = $this->scrada->cashBook->create($companyId, $data);

        // Assert
        $cashBook = $this->scrada->cashBook->get($companyId, $cashBookId);
        $this->assertSame('Scrada PHP SDK (created)', $cashBook->name->toString());
        $this->assertFalse($cashBook->active);
    }

    #[Group('cashBook')]
    #[Test]
    public function unlink_and_link_journal(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);
        $journalId = JournalId::fromString($_ENV['JOURNAL_ID']);
        // the journal's own cash book, so the journal tests keep working afterwards
        $cashBookId = CashBookId::fromString($_ENV['JOURNAL_CASH_BOOK_ID']);

        // Act
        $unlinked = $this->scrada->cashBook->unlinkJournal($companyId, $journalId);
        $linked = $this->scrada->cashBook->linkJournal($companyId, $journalId, $cashBookId);

        // Assert
        $this->assertTrue($unlinked);
        $this->assertTrue($linked);
    }

    #[Group('cashBook')]
    #[Test]
    public function update_cash_book(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);
        $cashBookId = CashBookId::fromString($_ENV['CASH_BOOK_ID']);

        $data = UpdateCashBook::parameters(
            active: true,
            name: Name::fromString('Scrada PHP SDK'),
            startDate: Date::fromString('2020-01-01'),
            endDate: Date::fromString('2020-12-31'),
            startBalance: Balance::zero(),
            warnBalanceTooHigh: Balance::fromInt(10_000),
            codaFileType: CodaFormat::OnlyLines,
            codaGenerationPeriodType: CodaGenerationPeriod::EveryDay,
            codaGenerationStartWeekDay: CodaGenerationDayOfWeek::Monday,
            allowEntryAfterCoda: true,
            addPaymentReference: false,
        );

        // Act
        $result = $this->scrada->cashBook->update(
            companyId: $companyId,
            cashBookId: $cashBookId,
            data: $data,
        );

        // Assert
        $this->assertTrue($result);
    }

    #[Group('cashBook')]
    #[Test]
    public function add_cash_book_lines(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);
        $cashBookId = CashBookId::fromString($_ENV['CASH_BOOK_ID']);

        $cashBook = array_find(
            $this->scrada->cashBook->all($companyId)->all(),
            static fn (CashBook $cashBook) => $cashBook->id->toString() === $cashBookId->toString(),
        );
        $startBalance = $cashBook->currentBalance;

        $data = AddCashBookLines::parameters(
            // the cash book is closed after its end date (see update_cash_book), so stay inside its period
            date: $cashBook->lastLineDate ?? $cashBook->startDate,
            startBalance: $startBalance,
            lines: CashBookLines::including(
                CashBookLine::privateDeposit(
                    amount: Amount::fromFloat(10.5),
                    remark: Remark::fromString('Scrada PHP SDK'),
                ),
            ),
            endBalance: Balance::fromFloat($startBalance->toFloat() + 10.5),
        );

        // Act
        $lineIds = $this->scrada->cashBook->addLines($companyId, $cashBookId, $data);

        // Assert
        $this->assertCount(1, $lineIds);
        $this->assertContainsOnlyInstancesOf(LineId::class, $lineIds);
    }
}
