<?php declare(strict_types=1);

namespace Scrada\Tests\Journal;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Scrada\Authentication\Credentials;
use Scrada\CashBook\Type\Primitive\LineId as CashBookLineId;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\ScradaConnector;
use Scrada\Core\Type\Primitive\Date;
use Scrada\Environments\Environment;
use Scrada\Journal\AddLines\AddJournalLines;
use Scrada\Journal\AddLines\JournalLine;
use Scrada\Journal\AddLines\JournalPaymentMethod;
use Scrada\Journal\Type\JournalLines;
use Scrada\Journal\Type\JournalPaymentMethods;
use Scrada\Journal\Type\Primitive\Amount;
use Scrada\Journal\Type\Primitive\CategoryId;
use Scrada\Journal\Type\Primitive\JournalId;
use Scrada\Journal\Type\Primitive\LineId;
use Scrada\Journal\Type\Primitive\PaymentMethodId;
use Scrada\Journal\Type\Primitive\Remark;
use Scrada\Journal\Type\Primitive\VatType;
use Scrada\RateLimiting\Throttling;
use Scrada\Tests\ScradaTest;

/** @mixin ScradaTest */
trait JournalTests
{
    #[Group('journal')]
    #[Test]
    public function add_journal_lines(): void
    {
        // Arrange
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);
        $journalId = JournalId::fromString($_ENV['JOURNAL_ID']);

        $data = AddJournalLines::parameters(
            date: $this->nextJournalLineDate($companyId, $journalId),
            lines: JournalLines::including(
                JournalLine::miscellaneous(
                    vatType: VatType::Belgium21,
                    amount: Amount::fromFloat(12.1),
                    categoryID: CategoryId::fromString($_ENV['JOURNAL_CATEGORY_ID']),
                    remark: Remark::fromString('Scrada PHP SDK'),
                ),
            ),
            paymentMethods: JournalPaymentMethods::including(
                JournalPaymentMethod::payment(
                    paymentMethodID: PaymentMethodId::fromString($_ENV['JOURNAL_PAYMENT_METHOD_ID']),
                    amount: Amount::fromFloat(12.1),
                ),
            ),
        );

        // Act
        $result = $this->scrada->journal->addLines($companyId, $journalId, $data);

        // Assert
        $this->assertCount(1, $result->journalLines);
        $this->assertContainsOnlyInstancesOf(LineId::class, $result->journalLines);
        $this->assertContainsOnlyInstancesOf(CashBookLineId::class, $result->cashBookLines ?? []);
    }

    #[Group('journal')]
    #[Test]
    public function journal_lines_cannot_mix_miscellaneous_and_correction(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Do not combine miscellaneous and correction lines.');

        JournalLines::including(
            JournalLine::miscellaneous(VatType::Belgium21, Amount::fromInt(1), $this->category()),
            JournalLine::correction(VatType::Belgium21, Amount::fromInt(-1), $this->category(), Remark::fromString('Typo')),
        );
    }

    #[Group('journal')]
    #[Test]
    public function journal_correction_lines_must_share_their_remark(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('All correction lines must have the same remark.');

        JournalLines::including(
            JournalLine::correction(VatType::Belgium21, Amount::fromInt(-1), $this->category(), Remark::fromString('Typo')),
            JournalLine::correction(VatType::Belgium6, Amount::fromInt(-1), $this->category(), Remark::fromString('Other')),
        );
    }

    #[Group('journal')]
    #[Test]
    public function journal_lines_must_not_be_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Journal lines must not be empty.');

        JournalLines::empty();
    }

    #[Group('journal')]
    #[Test]
    public function journal_payment_methods_must_match_the_lines_total(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The sum of the payment methods must equal the sum of the lines.');

        AddJournalLines::parameters(
            date: Date::fromString('2025-03-10'),
            lines: JournalLines::including(
                JournalLine::miscellaneous(VatType::Belgium21, Amount::fromFloat(12.1), $this->category()),
            ),
            paymentMethods: JournalPaymentMethods::including(
                JournalPaymentMethod::payment(PaymentMethodId::fromString($_ENV['JOURNAL_PAYMENT_METHOD_ID']), Amount::fromFloat(12)),
            ),
        );
    }

    private function category(): CategoryId
    {
        return CategoryId::fromString($_ENV['JOURNAL_CATEGORY_ID']);
    }

    /**
     * Each successful run fills a day, so ask the journal which day is next.
     * shortcut: raw "Get journal" request, replace once the SDK implements it.
     */
    private function nextJournalLineDate(CompanyId $companyId, JournalId $journalId): Date
    {
        $connector = new ScradaConnector(Credentials::present($_ENV['API_KEY'], $_ENV['PASSWORD']));
        $connector->useEnvironment(Environment::Test);
        $connector->useThrottling(Throttling::Wait);

        $request = new class ("company/{$companyId}/journal/{$journalId}") extends Request {
            protected Method $method = Method::GET;

            public function __construct(private readonly string $endpoint) {}

            public function resolveEndpoint(): string
            {
                return $this->endpoint;
            }
        };

        return Date::fromTimestamp($connector->send($request)->json('minimumPossibleLineDate'));
    }
}
