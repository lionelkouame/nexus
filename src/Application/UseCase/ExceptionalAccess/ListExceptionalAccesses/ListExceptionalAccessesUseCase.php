<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\Service\Security\ExceptionalAccessPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessList;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The exceptional accesses, with their decision and the trace of their uses: all of them for the
 * platform administrators, those of their structures for the people who hold the power to approve
 * them (the competent authority).
 *
 * @implements UseCaseInterface<ListExceptionalAccessesRequest, ListExceptionalAccessesResponse>
 */
final readonly class ListExceptionalAccessesUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private ExceptionalAccessPresenter $presenter,
    ) {}

    /**
     * @param ListExceptionalAccessesRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListExceptionalAccessesResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $accesses = $this->exceptionalAccesses->all();
        if (!$this->accessControl->actsAsPlatformAdmin($actor)) {
            $structures = array_map(static fn (StructureId $id): string => $id->value(), $this->authority->structuresOf($actor, Power::ApproveExceptionalAccess));
            if ([] === $structures && !$actor->isPlatformAdmin()) {
                throw ActionNotAllowedException::exceptionalAccessesNotVisible();
            }
            if (!$actor->hasSecondFactor()) {
                // Reading the requests and their justifications is a privileged access too.
                throw ActionNotAllowedException::secondFactorRequired();
            }
            $accesses = array_values(array_filter($accesses, static fn (ExceptionalAccess $access): bool => \in_array($access->structureId()->value(), $structures, true)));
        }

        return new ListExceptionalAccessesResponse(new ExceptionalAccessList(array_map($this->presenter->present(...), $accesses)));
    }
}
