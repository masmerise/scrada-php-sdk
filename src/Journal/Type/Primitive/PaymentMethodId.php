<?php declare(strict_types=1);

namespace Scrada\Journal\Type\Primitive;

use JsonSerializable;
use Stringable;
use Webmozart\Assert\Assert;

final readonly class PaymentMethodId implements JsonSerializable, Stringable
{
    private function __construct(private string $id)
    {
        Assert::uuid($id, 'Payment method ID must be a valid UUID.');
    }

    public static function fromString(string $id): self
    {
        return new self($id);
    }

    public function jsonSerialize(): string
    {
        return $this->id;
    }

    public function toString(): string
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
