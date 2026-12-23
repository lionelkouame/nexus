<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ProposeSource;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceEventKind;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * A coordinator proposes an official source to follow. Nothing is checked nor used before an
 * administrator of the structure authorises it.
 *
 * @implements UseCaseInterface<ProposeSourceRequest, ProposeSourceResponse>
 */
final readonly class ProposeSourceUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private StructureRepositoryInterface $structures,
        private WatchJournal $journal,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ProposeSourceRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ProposeSourceResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Coordinator);
        $frequency = CheckFrequency::tryFrom($request->frequency) ?? throw new InvalidValueException('The frequency must be weekly, monthly, quarterly or yearly.');
        $now = $this->clock->now();
        $source = new WatchedSource(WatchedSourceId::make($this->idGenerator->generate()), $structure->id(), new Label($request->name), new Label($request->publisher), new SourceAddress($request->address), new Label($request->territory, 100), $frequency, $actor->id(), $now);
        $this->journal->record($source, SourceEventKind::Proposed, [], null, $actor->id(), $now);

        return new ProposeSourceResponse($this->presenter->present($actor, $source));
    }
}
