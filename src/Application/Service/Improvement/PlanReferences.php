<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\Organisation;
use App\Domain\Entity\SourceChange;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ReadModel\Improvement\PlanReference;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * The references in use in the association of an organisation (LOT 04, § 3). They are validated
 * information, shown in the space so that a suggestion can name its source and its version. The
 * watch itself learns nothing about the plans.
 */
final readonly class PlanReferences
{
    public function __construct(
        private WatchedSourceRepositoryInterface $sources,
    ) {}

    /**
     * @return list<PlanReference>
     */
    public function of(Organisation $organisation): array
    {
        $references = [];
        foreach ($this->sources->ofStructure($organisation->structureId()) as $source) {
            foreach ($this->sources->changesWithStatus($source->id(), ChangeStatus::Active) as $change) {
                $references[] = new PlanReference($change->id()->value(), $change->reference()->value(), $source->name()->value(), $change->dates()->publishedOn?->value());
            }
        }

        return $references;
    }

    /**
     * @throws InvalidPlanException when it is not a reference in use in this association
     */
    public function get(Organisation $organisation, string $id): SourceChange
    {
        foreach ($this->of($organisation) as $reference) {
            if ($reference->id === $id) {
                try {
                    return $this->sources->getChange(SourceChangeId::make($id));
                } catch (InvalidValueException|SourceChangeNotFoundException) {
                    break;
                }
            }
        }
        throw InvalidPlanException::unusableReference();
    }
}
