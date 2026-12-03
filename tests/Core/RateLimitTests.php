<?php declare(strict_types=1);

namespace Scrada\Tests\Core;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Saloon\RateLimitPlugin\Limit;
use Scrada\Authentication\Credentials;
use Scrada\Core\Http\ScradaConnector;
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
}
