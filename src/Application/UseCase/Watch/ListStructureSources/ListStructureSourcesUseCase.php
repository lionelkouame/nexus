<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ListStructureSources;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The sources a structure follows: the authorised ones for its members, all of them for its
 * coordinators and administrators.
 *
 * @implements UseCaseInterface<ListStructureSourcesRequest, ListStructureSourcesResponse>
 */
final readonly class ListStructureSourcesUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private StructureRepositoryInterface $structures,
        private WatchedSourceRepositoryInterface $sources,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @param ListStructureSourcesRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListStructureSourcesResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Member);
        $sources = [];
        foreach ($this->sources->ofStructure($structure->id()) as $source) {
            if ($this->presenter->reads($actor, $source)) {
                $sources[] = $this->presenter->present($actor, $source);
            }
        }

        return new ListStructureSourcesResponse($sources, $this->accessControl->has($actor, $structure->id(), HabilitationRole::Coordinator));
    }
}
