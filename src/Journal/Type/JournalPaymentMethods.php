<?php declare(strict_types=1);

namespace Scrada\Journal\Type;

use Scrada\Core\Type\Collection;
use Scrada\Journal\AddLines\JournalPaymentMethod;
use Webmozart\Assert\Assert;

/** @extends Collection<JournalPaymentMethod> */
final readonly class JournalPaymentMethods extends Collection
{
    /** @param JournalPaymentMethod[] $items */
    protected function __construct(array $items = [])
    {
        Assert::notEmpty($items, 'Journal payment methods must not be empty. Omit them instead.');
        Assert::allIsInstanceOf($items, JournalPaymentMethod::class);

        parent::__construct(array_values($items));
    }

    /** The sum of the payment amounts, rounded to cents. */
    public function total(): float
    {
        return round(array_sum(array_map(static fn (JournalPaymentMethod $method) => $method->amount->toFloat(), $this->items)), 2);
    }
}
