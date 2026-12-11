<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess;

use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessDetails;

final readonly class ExceptionalAccessOutput
{
    /**
     * @param list<string> $uses when the access was used, most recent first
     */
    public function __construct(
        public string $id,
        public string $beneficiaryId,
        public string $beneficiaryName,
        public string $structureId,
        public string $structureName,
        public string $role,
        public string $justification,
        public int $hours,
        public string $status,
        public string $requestedAt,
        public ?string $decidedBy,
        public ?string $decidedAt,
        public ?string $endsAt,
        public ?string $revokedAt,
        public array $uses,
    ) {}

    public static function fromReadModel(ExceptionalAccessDetails $access): self
    {
        return new self(
            $access->id,
            $access->beneficiaryId,
            $access->beneficiaryName,
            $access->structureId,
            $access->structureName,
            $access->role,
            $access->justification,
            $access->hours,
            $access->status,
            $access->requestedAt->format(\DATE_ATOM),
            $access->decidedByName,
            $access->decidedAt?->format(\DATE_ATOM),
            $access->endsAt?->format(\DATE_ATOM),
            $access->revokedAt?->format(\DATE_ATOM),
            array_map(static fn (\DateTimeImmutable $use): string => $use->format(\DATE_ATOM), $access->uses),
        );
    }
}
