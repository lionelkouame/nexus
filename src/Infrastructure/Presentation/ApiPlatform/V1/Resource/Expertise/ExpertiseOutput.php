<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use App\Domain\ReadModel\Expertise\ExpertiseDetails;

final readonly class ExpertiseOutput
{
    /**
     * @param list<DeliverableOutput> $deliverables
     * @param list<ExpertiseVolunteerOutput> $volunteers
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
        public string $submittedAt,
        public array $deliverables,
        public array $volunteers,
    ) {}

    public static function fromReadModel(ExpertiseDetails $request): self
    {
        return new self(
            $request->id,
            $request->organisationId,
            $request->organisationName,
            $request->structureId,
            $request->subject,
            $request->scope,
            $request->deliverable,
            $request->skill,
            $request->reference,
            $request->referenceEvolved,
            $request->wishedOn,
            $request->late,
            $request->status,
            $request->answer,
            $request->existingWork,
            $request->missionId,
            $request->submittedAt->format(\DATE_ATOM),
            array_map(DeliverableOutput::fromReadModel(...), $request->deliverables),
            array_map(ExpertiseVolunteerOutput::fromReadModel(...), $request->volunteers),
        );
    }
}
