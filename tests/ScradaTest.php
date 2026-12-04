<?php declare(strict_types=1);

namespace Scrada\Tests;

use Dotenv\Dotenv;
use PHPUnit\Framework\TestCase;
use Scrada\Scrada;
use Scrada\Tests\Authentication\AuthenticationTests;
use Scrada\Tests\CashBook\CashBookTests;
use Scrada\Tests\Company\CompanyTests;
use Scrada\Tests\Core\FailureTests;
use Scrada\Tests\Core\RateLimitTests;
use Scrada\Tests\Core\RetryTests;
use Scrada\Tests\Journal\JournalTests;
use Scrada\Tests\Pos\PosTests;

final class ScradaTest extends TestCase
{
    use AuthenticationTests;
    use CashBookTests;
    use CompanyTests;
    use FailureTests;
    use JournalTests;
    use PosTests;
    use RateLimitTests;
    use RetryTests;

    private Scrada $scrada;

    protected function setUp(): void
    {
        $env = Dotenv::createImmutable(__DIR__);
        $env->load();

        $this->scrada = $this->newInstance($_ENV['API_KEY'], $_ENV['PASSWORD'])->useTest()->waitWhenThrottled();
    }
}
