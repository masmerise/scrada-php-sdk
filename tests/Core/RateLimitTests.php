<?php declare(strict_types=1);

namespace Scrada\Tests\Core;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Saloon\RateLimitPlugin\Limit;
use Scrada\Authentication\Credentials;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\ScradaConnector;
use Scrada\RateLimiting\Failure\Throttled;
use Scrada\RateLimiting\Throttling;
use Scrada\Tests\ScradaTest;

/** @mixin ScradaTest */
trait RateLimitTests
{
    #[Group('rateLimit')]
    #[Test]
    public function throttling_fails_by_default_and_can_wait(): void
    {
        // Arrange
        $connector = new ScradaConnector(Credentials::present($_ENV['API_KEY'], $_ENV['PASSWORD']));
        $shouldSleep = static fn () => array_map(static fn (Limit $limit) => $limit->getShouldSleep(), $connector->getLimits());

        // Act & Assert
        $this->assertNotContains(true, $shouldSleep());

        $connector->useThrottling(Throttling::Wait);
        $this->assertNotContains(false, $shouldSleep());

        $connector->useThrottling(Throttling::Fail);
        $this->assertNotContains(true, $shouldSleep());
    }

    #[Group('rateLimit')]
    #[Test]
    public function throttling_fails_with_a_rate_limit_exception(): void
    {
        // Arrange
        $scrada = $this->newInstance($_ENV['API_KEY'], $_ENV['PASSWORD'])->useTest()->failWhenThrottled();
        $companyId = CompanyId::fromString($_ENV['COMPANY_ID']);

        try {
            // Act
            for ($i = 0; $i <= 10; $i++) {
                $scrada->company->get($companyId);
            }

            $this->fail('The rate limit was not reached.');
        } catch (Throttled $ex) {
            // Assert
            $this->assertGreaterThanOrEqual(0, $ex->retryAfterSeconds);
            $this->assertLessThanOrEqual(60, $ex->retryAfterSeconds);
        }
    }
}
