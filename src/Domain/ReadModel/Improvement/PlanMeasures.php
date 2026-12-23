<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * What the accepted actions of a plan show on a given day (LOT 04, § 6). Each action is counted once.
 * The actions closed before being carried out are apart, outside the denominator ("retained"). A
 * rate is null when it cannot be worked out. None of this measures conformity nor effectiveness.
 */
final readonly class PlanMeasures
{
    public int $retained;
    public ?float $doneRate;
    public ?float $verifiedRate;

    /**
     * @param int $postponed open actions whose due date was postponed, already counted among the open ones
     */
    public function __construct(
        public string $on,
        public int $verified,
        public int $declared,
        public int $openOnTime,
        public int $openLate,
        public int $openWithoutDueDate,
        public int $abandoned,
        public int $postponed,
    ) {
        $this->retained = $verified + $declared + $openOnTime + $openLate + $openWithoutDueDate;
        $this->doneRate = self::rate($verified + $declared, $this->retained);
        $this->verifiedRate = self::rate($verified, $this->retained);
    }

    private static function rate(int $part, int $whole): ?float
    {
        return 0 === $whole ? null : round(100 * $part / $whole, 1);
    }
}
