<?php

declare(strict_types=1);

namespace App\Application\Service\Report;

use App\Domain\ReadModel\Report\AnonymisedFigure;
use App\Domain\ValueObject\Report\CollectiveMeasure;
use App\Domain\ValueObject\Report\SmallCountThreshold;

/**
 * Publishes totals nobody can be found in (LOT 04, § 7). The total of an association is published
 * only if enough organisations account for it; the other associations are put together, and that
 * total obeys the same rule. The grand total adds up what is published only, so that no
 * subtraction gives back what is withheld.
 */
final readonly class Anonymiser
{
    public function __construct(
        private SmallCountThreshold $threshold,
    ) {}

    public function threshold(): int
    {
        return $this->threshold->value;
    }

    /**
     * @param array<string, list<int>> $values one value per organisation, by association
     */
    public function publish(CollectiveMeasure $measure, array $values): AnonymisedFigure
    {
        $published = [];
        $rest = [];
        foreach ($values as $association => $counts) {
            if ($this->isEnough($counts)) {
                $published[$association] = array_sum($counts);
            } else {
                $rest = [...$rest, ...$counts];
            }
        }
        $others = $this->isEnough($rest) ? array_sum($rest) : null;

        return new AnonymisedFigure(
            $measure->indicator()->value,
            $measure->value,
            $published,
            $others,
            [] === $published && null === $others ? null : array_sum($published) + ($others ?? 0),
            null === $others && \count($published) < \count($values),
        );
    }

    /**
     * Only the organisations that account for the total protect one another: a zero hides nobody.
     *
     * @param list<int> $counts
     */
    private function isEnough(array $counts): bool
    {
        return \count(array_filter($counts)) >= $this->threshold->value;
    }
}
