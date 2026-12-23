<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission;

use App\Domain\ReadModel\Mission\MissionDetails;

final readonly class MissionOutput
{
    public function __construct(
        public string $id,
        public string $projectId,
        public string $title,
        public string $description,
        public string $dueOn,
        public ?string $requiredSkill,
        public ?string $myParticipation,
        public bool $expertise,
    ) {}

    public static function fromReadModel(MissionDetails $mission): self
    {
        return new self($mission->id, $mission->projectId, $mission->title, $mission->description, $mission->dueOn, $mission->requiredSkill, $mission->myParticipation, $mission->expertise);
    }
}
