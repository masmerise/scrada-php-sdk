<?php declare(strict_types=1);

namespace Scrada\Journal\Type\Primitive;

use JsonSerializable;
use Stringable;
use Webmozart\Assert\Assert;

final readonly class InvoiceReference implements JsonSerializable, Stringable
{
    private function __construct(private string $value)
    {
        Assert::notEmpty($value, 'Invoice reference must not be empty.');
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
