<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Membership;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Membership\ListStructureMemberships\ListStructureMembershipsRequest;
use App\Application\UseCase\Membership\ListStructureMemberships\ListStructureMembershipsUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership\MembershipOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<MembershipOutput>
 */
final readonly class ListStructureMembershipsProvider implements ProviderInterface
{
    public function __construct(
        private ListStructureMembershipsUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     *
     * @return list<MembershipOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(MembershipOutput::fromReadModel(...), $this->useCase->execute(new ListStructureMembershipsRequest($this->currentUser->id(), $uriVariables['structureId'] ?? ''))->readModel);
    }
}
