<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Shared;

use App\Domain\Exception\InvalidValueException;

/**
 * A calendar day (YYYY-MM-DD), without time nor time zone: a due date, a day of availability...
 */
final readonly class Day implements \Stringable
{
    private string $value;

    /**
     * @throws InvalidValueException
     */
    public function __construct(string $value)
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (false === $date || $date->format('Y-m-d') !== $value) {
            throw new InvalidValueException('A day must be a valid date written YYYY-MM-DD.');
        }
        $this->value = $value;
    }

    public static function of(\DateTimeImmutable $moment): self
    {
        try {
            return new self($moment->format('Y-m-d'));
        } catch (InvalidValueException $exception) {
            throw new \LogicException('A formatted date is always a valid day.', previous: $exception);
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function isBefore(self $other): bool
    {
        return $this->value < $other->value;
    }

    public function isAfter(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function daysUntil(self $other): int
    {
        $from = new \DateTimeImmutable($this->value);
        $to = new \DateTimeImmutable($other->value);

        return (int) $from->diff($to)->format('%r%a');
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
