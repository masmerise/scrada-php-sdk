<?php declare(strict_types=1);

namespace Scrada\RateLimiting\Failure;

use Saloon\RateLimitPlugin\Exceptions\RateLimitReachedException;
use Scrada\Core\Failure\ScradaException;

final class Throttled extends ScradaException
{
    private function __construct(
        /**
         * Seconds until the rate limit is released and requests can be sent again.
         */
        public readonly int $retryAfterSeconds,
        RateLimitReachedException $previous,
    ) {
        parent::__construct("Scrada's rate limit has been reached. Retry after {$retryAfterSeconds} seconds.", previous: $previous);
    }

    public static function retryLater(RateLimitReachedException $ex): self
    {
        return new self(max(0, $ex->getLimit()->getRemainingSeconds()), $ex);
    }
}
