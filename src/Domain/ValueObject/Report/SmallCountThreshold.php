<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

use App\Domain\Exception\InvalidValueException;

/**
 * The number of organisations under which an international figure is not published (LOT 04, § 7).
 */
final readonly class SmallCountThreshold
{
    /**
     * @throws InvalidValueException
     */
    public function __construct(
        public int $value,
    ) {
        if ($value < 3 || $value > 100) {
            throw new InvalidValueException('The threshold of the small counts is between 3 and 100 organisations.');
        }
    }
}
