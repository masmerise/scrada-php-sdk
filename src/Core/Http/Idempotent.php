<?php declare(strict_types=1);

namespace Scrada\Core\Http;

/**
 * Marks a request that Scrada processes at most once, so it is safe to retry automatically.
 *
 * @internal
 */
interface Idempotent {}
