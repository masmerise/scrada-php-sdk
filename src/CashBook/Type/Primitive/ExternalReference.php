<?php declare(strict_types=1);

namespace Scrada\CashBook\Type\Primitive;

use JsonSerializable;
use Stringable;
use Webmozart\Assert\Assert;

final readonly class ExternalReference implements JsonSerializable, Stringable
{
    private function __construct(private string $value)
    {
        Assert::notEmpty($value, 'External reference must not be empty.');
        Assert::maxLength($value, 100, 'External reference must not exceed 100 characters.');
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
