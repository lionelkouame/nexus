<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Membership;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipRequest;
use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership\ChangeMembershipInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership\MembershipOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ChangeMembershipInput, MembershipOutput>
 */
final readonly class ChangeMembershipProcessor implements ProcessorInterface
{
    public function __construct(
        private ChangeMembershipUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): MembershipOutput
    {
        return MembershipOutput::fromReadModel($this->useCase->execute(new ChangeMembershipRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->category, $data->status))->readModel);
    }
}
