<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\CreateDemoGame;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DemoGame;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A coordinator sets up a fictitious game with the reference date they choose.
 *
 * @implements UseCaseInterface<CreateDemoGameRequest, CreateDemoGameResponse>
 */
final readonly class CreateDemoGameUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private StructureRepositoryInterface $structures,
        private DemoPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param CreateDemoGameRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws StructureNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): CreateDemoGameResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $this->access->requireOpen();
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Coordinator);
        $game = new DemoGame(DemoGameId::make($this->idGenerator->generate()), $structure->id(), new Label($request->name), new Day($request->referenceOn), $actor->id(), $this->clock->now());
        $this->games->save($game);

        return new CreateDemoGameResponse($this->presenter->board($actor, $game));
    }
}
