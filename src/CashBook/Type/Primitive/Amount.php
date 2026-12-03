<?php declare(strict_types=1);

namespace Scrada\CashBook\Type\Primitive;

use JsonSerializable;
use Stringable;
use Webmozart\Assert\Assert;

final readonly class Amount implements JsonSerializable, Stringable
{
    private function __construct(private float $amount)
    {
        Assert::same(round($amount, 2), $amount, 'Amount must have a maximum precision of 2 decimals.');
    }

    public static function fromInt(int $amount): self
    {
        return new self((float) $amount);
    }

    public static function fromFloat(float $amount): self
    {
        return new self($amount);
    }

    public function jsonSerialize(): float
    {
        return $this->amount;
    }

    public function toFloat(): float
    {
        return $this->amount;
    }

    public function __toString(): string
    {
        return (string) $this->amount;
    }
}
