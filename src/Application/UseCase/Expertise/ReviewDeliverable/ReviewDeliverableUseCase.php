<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ReviewDeliverable;

use App\Application\Service\Expertise\ExpertiseAccess;
use App\Application\Service\Expertise\ExpertiseNotice;
use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseDeliverableNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Shared\Text;

/**
 * A coordinator who is not its author validates a version, which hands it over to the organisation, or
 * asks for changes.
 *
 * @implements UseCaseInterface<ReviewDeliverableRequest, ReviewDeliverableResponse>
 */
final readonly class ReviewDeliverableUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExpertiseAccess $access,
        private ExpertiseRepositoryInterface $expertise,
        private ExpertisePresenter $presenter,
        private ExpertiseNotice $notice,
        private TransactionInterface $transaction,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ReviewDeliverableRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExpertiseDeliverableNotFoundException
     * @throws ExpertiseRequestNotFoundException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidExpertiseException
     * @throws InvalidValueException
     * @throws SkillNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ReviewDeliverableResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $deliverable = $this->expertise->getDeliverable(ExpertiseDeliverableId::make($request->deliverableId, $this->idValidator));
            $expertise = $this->access->load($actor, $deliverable->requestId()->value());
        } catch (InvalidValueException|ExpertiseRequestNotFoundException) {
            throw ExpertiseDeliverableNotFoundException::withId($request->deliverableId);
        }
        $this->access->requireCoordination($actor, $expertise);
        $expertise->requireRunning();
        $note = null === $request->note || '' === trim($request->note) ? null : new Text($request->note, 2000);
        $now = $this->clock->now();
        switch ($request->decision) {
            case 'validate':
                $deliverable->validate($actor->id(), $note, $now);
                $expertise->deliver();
                break;
            case 'request_changes':
                $deliverable->requestChanges($actor->id(), $note ?? throw InvalidExpertiseException::reasonRequired(), $now);
                break;
            default:
                throw new InvalidValueException('The decision must be validate or request_changes.');
        }
        $this->transaction->run(function () use ($deliverable, $expertise, $request, $now): void {
            $this->expertise->saveDeliverable($deliverable);
            if ('validate' === $request->decision) {
                $this->expertise->save($expertise);
                $this->notice->moved($expertise, $now);
            }
        });

        return new ReviewDeliverableResponse($this->presenter->details($actor, $expertise));
    }
}
