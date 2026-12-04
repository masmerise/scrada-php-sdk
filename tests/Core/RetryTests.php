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
use Scrada\Core\Http\ScradaConnector;
use Scrada\Tests\ScradaTest;

/** @mixin ScradaTest */
trait RetryTests
{
    #[Group('retry')]
    #[Test]
    public function only_get_requests_are_retried(): void
    {
        // Arrange
        $connector = self::connector();
        $retries = static function (Method $method) use ($connector): bool {
            $request = self::requestFor($method);
            $exception = new FatalRequestException(new RuntimeException('timeout'), new PendingRequest($connector, $request));

            return $connector->handleRetry($exception, $request);
        };

        // Act & Assert
        $this->assertTrue($retries(Method::GET));
        $this->assertFalse($retries(Method::POST));
        $this->assertFalse($retries(Method::PUT));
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

    private static function requestFor(Method $method): Request
    {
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
