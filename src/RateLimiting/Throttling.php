<?php declare(strict_types=1);

namespace Scrada\RateLimiting;

/** @internal */
enum Throttling
{
    case Fail;
    case Wait;

    public function isWait(): bool
    {
        return $this === self::Wait;
    }
}
