<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership;

use App\Domain\ReadModel\Membership\MembershipDetails;

final readonly class MembershipOutput
{
    public function __construct(
        public string $id,
        public string $accountId,
        public string $accountName,
        public string $structureId,
        public string $structureCode,
        public string $structureName,
        public string $category,
        public string $status,
        public string $effectiveFrom,
    ) {}

    public static function fromReadModel(MembershipDetails $membership): self
    {
        return new self($membership->id, $membership->accountId, $membership->accountName, $membership->structureId, $membership->structureCode, $membership->structureName, $membership->category, $membership->status, $membership->effectiveFrom->format(\DATE_ATOM));
    }
}
