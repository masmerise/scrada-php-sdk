<?php declare(strict_types=1);

namespace Scrada\Tests\Core;

use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Saloon\Enums\Method;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Scrada\Authentication\Credentials;
use Scrada\CashBook\AddLines\Request\AddCashBookLinesRequest;
use Scrada\CashBook\All\Request\GetAllCashBooksRequest;
use Scrada\CashBook\Create\Request\CreateCashBookRequest;
use Scrada\CashBook\Get\Request\GetCashBookRequest;
use Scrada\CashBook\LinkJournal\Request\LinkJournalRequest;
use Scrada\CashBook\Update\Request\UpdateCashBookRequest;
use Scrada\Company\Get\Request\GetCompanyRequest;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Company\Update\Request\UpdateCompanyRequest;
use Scrada\Core\Http\Idempotent;
use Scrada\Core\Http\ScradaConnector;
use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\AddLines\AddJournalLines;
use Scrada\Journal\AddLines\JournalLine;
use Scrada\Journal\AddLines\JournalPaymentMethod;
use Scrada\Journal\AddLines\Request\AddJournalLinesRequest;
use Scrada\Journal\Type\JournalLines;
use Scrada\Journal\Type\JournalPaymentMethods;
use Scrada\Journal\Type\Primitive\Amount;
use Scrada\Journal\Type\Primitive\CategoryId;
use Scrada\Journal\Type\Primitive\JournalId;
use Scrada\Journal\Type\Primitive\LineId;
use Scrada\Journal\Type\Primitive\PaymentMethodId;
use Scrada\Journal\Type\Primitive\VatType;
use Scrada\Pos\AddReceipts\Request\AddReceiptsRequest;
use Scrada\Tests\ScradaTest;

/** @mixin ScradaTest */
trait RetryTests
{
    #[Group('retry')]
    #[Test]
    public function only_requests_scrada_processes_at_most_once_are_retried(): void
    {
        // Arrange
        $retried = [
            GetAllCashBooksRequest::class, GetCashBookRequest::class, GetCompanyRequest::class,
            UpdateCompanyRequest::class, UpdateCashBookRequest::class, LinkJournalRequest::class,
            AddReceiptsRequest::class, // deduplicated on receiptID, or number + date
            AddCashBookLinesRequest::class, // a replay is rejected: incorrect start balance
            AddJournalLinesRequest::class, // only with lastJournalLineID, see below
        ];
        $notRetried = [CreateCashBookRequest::class];

        // Act & Assert
        foreach ($retried as $class) {
            $this->assertTrue(is_subclass_of($class, Idempotent::class), $class);
        }
        foreach ($notRetried as $class) {
            $this->assertFalse(is_subclass_of($class, Idempotent::class), $class);
        }

        $connector = self::connector();
        $this->assertTrue($this->retries($connector, self::requestFor(Method::GET, idempotent: true)));
        $this->assertFalse($this->retries($connector, self::requestFor(Method::GET, idempotent: false)));
    }

    #[Group('retry')]
    #[Test]
    public function journal_lines_are_only_retried_with_the_last_journal_line_id(): void
    {
        // Arrange
        $connector = self::connector();
        $request = static fn (?LineId $last): AddJournalLinesRequest => new AddJournalLinesRequest(
            CompanyId::fromString($_ENV['COMPANY_ID']),
            JournalId::fromString($_ENV['JOURNAL_ID']),
            AddJournalLines::parameters(
                date: Date::fromString('2025-03-10'),
                lines: JournalLines::including(
                    JournalLine::miscellaneous(VatType::Belgium21, Amount::fromFloat(12.1), CategoryId::fromString($_ENV['JOURNAL_CATEGORY_ID'])),
                ),
                paymentMethods: JournalPaymentMethods::including(
                    JournalPaymentMethod::payment(PaymentMethodId::fromString($_ENV['JOURNAL_PAYMENT_METHOD_ID']), Amount::fromFloat(12.1)),
                ),
                lastJournalLineID: $last,
            ),
        );

        // Act & Assert
        $this->assertTrue($this->retries($connector, $request(LineId::fromString('573c592a-67d9-4f7c-98cf-d76083d80f9b'))));
        $this->assertFalse($this->retries($connector, $request(null)));
    }

    #[Group('retry')]
    #[Test]
    public function server_errors_without_an_error_code_have_failed(): void
    {
        // Arrange
        $connector = self::connector();
        $request = self::requestFor(Method::GET);
        $failed = static fn (int $status, string $body): bool => $connector->hasRequestFailed(new Response(
            new PsrResponse($status, body: $body),
            new PendingRequest($connector, $request),
            new PsrRequest('GET', 'https://example.test'),
        ));

        // Act & Assert
        $this->assertTrue($failed(500, '{"defaultFormat":"Oops"}'));
        $this->assertTrue($failed(502, '<html>Bad Gateway</html>'));
        $this->assertFalse($failed(500, '{"errorCode":110,"defaultFormat":"Oops"}'));
        $this->assertFalse($failed(400, '{"defaultFormat":"Oops"}'));
    }

    /** No rate limiting: building a PendingRequest would spend the live tests' (shared, static) budget. */
    private static function connector(): ScradaConnector
    {
        return new ScradaConnector(Credentials::present($_ENV['API_KEY'], $_ENV['PASSWORD']))->useRateLimitPlugin(false);
    }

    /** Saloon retries only when both the connector and the request allow it. */
    private function retries(ScradaConnector $connector, Request $request): bool
    {
        $exception = new FatalRequestException(new RuntimeException('timeout'), new PendingRequest($connector, $request));

        return $connector->handleRetry($exception, $request) && $request->handleRetry($exception, $request);
    }

    private static function requestFor(Method $method, bool $idempotent = false): Request
    {
        if ($idempotent) {
            return new class ($method) extends Request implements Idempotent {
                public function __construct(Method $method)
                {
                    $this->method = $method;
                }

                public function resolveEndpoint(): string
                {
                    return '/';
                }
            };
        }

        return new class ($method) extends Request {
            public function __construct(Method $method)
            {
                $this->method = $method;
            }

            public function resolveEndpoint(): string
            {
                return '/';
            }
        };
    }
}
