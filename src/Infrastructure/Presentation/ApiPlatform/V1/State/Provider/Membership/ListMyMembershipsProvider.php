<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Membership;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Membership\ListMyMemberships\ListMyMembershipsRequest;
use App\Application\UseCase\Membership\ListMyMemberships\ListMyMembershipsUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership\MembershipOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<MembershipOutput>
 */
final readonly class ListMyMembershipsProvider implements ProviderInterface
{
    public function __construct(
        private ListMyMembershipsUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @return list<MembershipOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(MembershipOutput::fromReadModel(...), $this->useCase->execute(new ListMyMembershipsRequest($this->currentUser->id()))->readModel);
    }
}
