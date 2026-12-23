<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\DecideIndicatorSharing;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Report\IndicatorSharingPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\IndicatorDecision;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\IndicatorSharingRepositoryInterface;
use App\Domain\ValueObject\Report\IndicatorDecisionId;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;

/**
 * A representative allows an indicator to be counted, or withdraws it. The next report obeys at once.
 * Not answering has no effect.
 *
 * @implements UseCaseInterface<DecideIndicatorSharingRequest, DecideIndicatorSharingResponse>
 */
final readonly class DecideIndicatorSharingUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private IndicatorSharingRepositoryInterface $sharing,
        private IndicatorSharingPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideIndicatorSharingRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): DecideIndicatorSharingResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $indicator = SharedIndicator::tryFrom($request->indicator) ?? throw new InvalidValueException('Unknown indicator.');
        $level = SharingLevel::tryFrom($request->level) ?? throw new InvalidValueException('The level must be none, national or international.');
        if ($level->value !== $this->presenter->of($organisation)->levels[$indicator->value]) {
            $this->sharing->add(new IndicatorDecision(IndicatorDecisionId::make($this->idGenerator->generate()), $organisation->id(), $indicator, $level, $actor->id(), $this->clock->now()));
        }

        return new DecideIndicatorSharingResponse($this->presenter->of($organisation));
    }
}
