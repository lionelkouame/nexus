<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

use App\Domain\Exception\InvalidValueException;

/**
 * The web address of an official source: https, without credentials, at most 500 characters. The
 * platform never fetches it: a person consults it.
 */
final readonly class SourceAddress implements \Stringable
{
    private string $value;

    /**
     * @throws InvalidValueException
     */
    public function __construct(string $value)
    {
        $value = trim($value);
        $parts = parse_url($value);
        if (mb_strlen($value) > 500 || false === filter_var($value, \FILTER_VALIDATE_URL) || !\is_array($parts) || 'https' !== strtolower($parts['scheme'] ?? '') || isset($parts['user'])) {
            throw new InvalidValueException('The address of a source must be a valid https address of at most 500 characters.');
        }
        $this->value = $value;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
