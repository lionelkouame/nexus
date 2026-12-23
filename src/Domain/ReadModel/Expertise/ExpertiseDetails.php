<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Expertise;

/**
 * A request as its reader may see it: its organisation gets a minimal status and the validated
 * versions; the coordination and the assigned experts get the work in progress, and the name of the
 * organisation only if it chose to share it.
 */
final readonly class ExpertiseDetails
{
    /**
     * @param bool                     $referenceEvolved the reference is not the one in use any more
     * @param list<DeliverableDetails> $deliverables
     * @param list<ExpertiseVolunteer> $volunteers       for the coordination
     */
    public function __construct(
        public string $id,
        public ?string $organisationId,
        public ?string $organisationName,
        public string $structureId,
        public string $subject,
        public string $scope,
        public string $deliverable,
        public ?string $skill,
        public ?string $reference,
        public bool $referenceEvolved,
        public string $wishedOn,
        public bool $late,
        public string $status,
        public ?string $answer,
        public ?string $existingWork,
        public ?string $missionId,
        public \DateTimeImmutable $submittedAt,
        public bool $represents,
        public bool $coordinates,
        public bool $contributes,
        public array $deliverables,
        public array $volunteers,
    ) {}
}
